<?php

namespace App\Http\Controllers;

use App\Enums\ConsentPurpose;
use App\Enums\VisitStatus;
use App\Http\Requests\PatientRequest;
use App\Models\AuditLog;
use App\Models\MedicalCondition;
use App\Models\Patient;
use App\Models\Setting;
use App\Services\PatientService;
use App\Services\PrescriptionService;
use App\Services\TimelineService;
use App\Support\Mobile;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PatientController extends Controller
{
    public function __construct(private PatientService $patients) {}

    public function index(Request $request): View
    {
        $archived = $request->boolean('archived');

        return view('patients.index', [
            'patients' => Patient::query()->search($request->string('q'))
                ->when($archived, fn ($query) => $query->whereNotNull('archived_at'), fn ($query) => $query->whereNull('archived_at'))
                ->withMax(['visits' => fn ($query) => $query->where('status', '!=', VisitStatus::Cancelled)], 'visit_date')
                ->latest('id')->paginate(25)->withQueryString(),
            'archived' => $archived,
        ]);
    }

    public function search(Request $request): JsonResponse
    {
        $term = $request->string('q')->trim()->toString();

        return response()->json(mb_strlen($term) < 2 ? [] : Patient::query()->search($term)->whereNull('archived_at')->orderBy('name')->limit(8)->get()
            ->map(fn (Patient $patient) => [
                'id' => $patient->id, 'name' => $patient->name, 'code' => $patient->patient_code,
                'mobile' => $patient->mobile, 'age' => $patient->ageGender(), 'url' => route('patients.show', $patient),
            ]));
    }

    public function duplicates(Request $request): JsonResponse
    {
        $birthDate = rescue(fn () => PatientService::birthDate($request->only('date_of_birth', 'age')), null, false);

        return response()->json($this->patients->possibleDuplicates(
            Mobile::normalise($request->input('mobile')) ?: null, $request->input('name'), $birthDate, $request->integer('except') ?: null,
        )->map(fn (Patient $patient) => [
            'name' => $patient->name, 'code' => $patient->patient_code, 'mobile' => $patient->mobile,
            'age' => $patient->ageGender(), 'url' => route('patients.show', $patient), 'archived' => (bool) $patient->archived_at,
        ]));
    }

    public function create(): View
    {
        return view('patients.form', ['patient' => null, 'conditions' => MedicalCondition::query()->active()->orderBy('sort_order')->get()]);
    }

    public function store(PatientRequest $request): RedirectResponse
    {
        $data = $request->validated();

        if (! $request->boolean('confirm_duplicate')) {
            $matches = $this->patients->possibleDuplicates($data['mobile'], $data['name'], PatientService::birthDate($data));
            if ($matches->isNotEmpty()) {
                return back()->withInput()->with('duplicates', $matches->map(fn (Patient $p) => [
                    'id' => $p->id, 'label' => "{$p->name} · {$p->patient_code} · {$p->mobile} · {$p->ageGender()}",
                ])->all());
            }
        }

        $patient = DB::transaction(function () use ($data, $request): Patient {
            $patient = $this->patients->register($data, $request->user());
            foreach ([[ConsentPurpose::DataProcessing, 'consent_data'], [ConsentPurpose::Treatment, 'consent_treatment'], [ConsentPurpose::Whatsapp, 'consent_whatsapp']] as [$purpose, $field]) {
                if ($request->boolean($field)) {
                    $patient->consents()->create([
                        'purpose' => $purpose, 'granted' => true, 'method' => 'written',
                        'given_by' => ($data['consent_given_by'] ?? null) ?: ($patient->isMinor() ? $data['guardian_name'] : $patient->name),
                        'relationship' => $patient->isMinor() ? (($data['guardian_relation'] ?? null) ?: 'Guardian') : 'Self',
                        'notice_text' => Setting::consentNotice(), 'recorded_by' => $request->user()->id,
                    ]);
                }
            }

            return $patient;
        });

        return redirect()->route('patients.show', $patient)->with('status', "{$patient->name} registered as {$patient->patient_code}.");
    }

    public function show(Request $request, Patient $patient, PrescriptionService $prescriptions): View
    {
        AuditLog::record('viewed', 'Patient profile opened', $patient, $patient->id);
        $clinical = $request->user()->can('clinical.view');
        $patient->load(['latestHistory.conditions', 'latestHistory.recorder', 'latestVitals', 'consents' => fn ($q) => $q->latest('id')]);

        return view('patients.show', [
            'patient' => $patient,
            'clinical' => $clinical,
            'todayVisit' => $patient->visits()->whereDate('visit_date', today())->where('status', '!=', VisitStatus::Cancelled)->latest('id')->first(),
            'appointments' => $patient->appointments()->with('treatment')->latest('starts_at')->limit(10)->get(),
            'followUps' => $patient->followUps()->latest('due_date')->limit(10)->get(),
            'invoices' => $patient->invoices()->latest('id')->limit(10)->get(),
            'vitals' => $patient->vitalSigns()->with('recorder')->latest('id')->limit(10)->get(),
            'histories' => $patient->medicalHistories()->with(['conditions', 'recorder'])->latest('id')->limit(10)->get(),
            'consultations' => $clinical ? $patient->consultations()->with(['diagnoses'])->latest('id')->get() : collect(),
            'treatments' => $clinical ? $patient->treatments()->with(['teeth', 'sessions'])->latest('id')->get() : collect(),
            'prescriptions' => $request->user()->can('prescriptions.print') ? $patient->prescriptions()->with('items')->whereNotNull('approved_at')->latest('id')->get() : collect(),
            'conditions' => MedicalCondition::query()->active()->orderBy('sort_order')->get(),
        ]);
    }

    public function edit(Patient $patient): View
    {
        return view('patients.form', ['patient' => $patient, 'conditions' => collect()]);
    }

    public function update(PatientRequest $request, Patient $patient): RedirectResponse
    {
        $data = $request->validated();
        // Keep an exact estimated date unless the age was actually changed.
        if (empty($data['date_of_birth']) && $patient->dob_is_estimated && (int) $data['age'] === $patient->age()) {
            $this->patients->update($patient, [...$data, 'date_of_birth' => $patient->date_of_birth->toDateString()]);
            $patient->update(['dob_is_estimated' => true]);
        } else {
            $this->patients->update($patient, $data);
        }

        return redirect()->route('patients.show', $patient)->with('status', 'Details updated.');
    }

    public function archive(Patient $patient): RedirectResponse
    {
        $patient->update(['archived_at' => $patient->archived_at ? null : now()]);

        return back()->with('status', $patient->archived_at ? 'Profile archived. Its records are kept.' : 'Profile restored.');
    }

    public function timeline(Request $request, Patient $patient, TimelineService $timeline): View
    {
        AuditLog::record('viewed', 'Patient history opened', $patient, $patient->id);

        return view('patients.timeline', [
            'patient' => $patient,
            'events' => $timeline->for($patient, $request->user()->can('clinical.view')),
        ]);
    }

    /** The patient's copy of their own record, for access requests under the DPDP Act. */
    public function export(Request $request, Patient $patient, TimelineService $timeline): Response
    {
        AuditLog::record('exported', 'Patient record exported', $patient, $patient->id);

        return Pdf::loadView('pdf.patient-record', [
            'patient' => $patient->load('latestHistory.conditions'),
            'events' => $timeline->for($patient, true)->reverse(),
        ])->download("{$patient->patient_code}-record.pdf");
    }

    public function storeHistory(Request $request, Patient $patient): RedirectResponse
    {
        $data = $request->validate([
            'condition_ids' => ['array'], 'condition_ids.*' => ['integer', 'exists:medical_conditions,id'], ...PatientRequest::historyRules(),
        ]);
        $this->patients->recordHistory($patient, $data, $request->user());

        return back()->with('status', 'Medical history saved. Earlier versions are kept.');
    }

    public function storeVitals(Request $request, Patient $patient): RedirectResponse
    {
        $data = $request->validate([
            'systolic' => ['nullable', 'required_with:diastolic', 'integer', 'between:50,300'],
            'diastolic' => ['nullable', 'required_with:systolic', 'integer', 'between:20,200', 'lt:systolic'],
            'pulse' => ['nullable', 'integer', 'between:20,250'],
            'temperature' => ['nullable', 'numeric', 'between:85,115'],
            'oxygen_saturation' => ['nullable', 'integer', 'between:50,100'],
            'weight' => ['nullable', 'numeric', 'between:1,400'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);
        if (array_filter($data) === []) {
            return back()->withErrors(['systolic' => 'Enter at least one reading.']);
        }
        $visit = $patient->visits()->whereDate('visit_date', today())->where('status', '!=', VisitStatus::Cancelled)->latest('id')->first();
        $patient->vitalSigns()->create([...$data, 'visit_id' => $visit?->id, 'recorded_by' => $request->user()->id]);

        return back()->with('status', 'Vital signs saved.');
    }

    public function storeConsent(Request $request, Patient $patient): RedirectResponse
    {
        $data = $request->validate([
            'purpose' => ['required', Rule::enum(ConsentPurpose::class)],
            'granted' => ['required', 'boolean'],
            'given_by' => ['required', 'string', 'max:120'],
            'relationship' => ['required', 'string', 'max:40'],
            'method' => ['required', Rule::in(['written', 'verbal', 'digital'])],
        ]);
        $patient->consents()->create([...$data, 'notice_text' => Setting::consentNotice(), 'recorded_by' => $request->user()->id]);

        return back()->with('status', $data['granted'] ? 'Consent recorded.' : 'Withdrawal of consent recorded.');
    }
}
