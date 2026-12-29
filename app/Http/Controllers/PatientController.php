<?php

namespace App\Http\Controllers;

use App\Enums\ConsentPurpose;
use App\Enums\VisitStatus;
use App\Enums\VisitType;
use App\Http\Requests\PatientRequest;
use App\Http\Requests\VitalSignRequest;
use App\Models\AuditLog;
use App\Models\LookupOption;
use App\Models\MedicalCondition;
use App\Models\Patient;
use App\Models\Setting;
use App\Models\Treatment;
use App\Services\ConsultationService;
use App\Services\PatientService;
use App\Services\TimelineService;
use App\Services\VisitService;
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
                ->with('latestHistory.conditions')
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
                'mobile' => $patient->phoneLabel(), 'age' => $patient->ageGender(), 'url' => route('patients.show', $patient),
            ]));
    }

    public function duplicates(Request $request): JsonResponse
    {
        $birthDate = rescue(fn () => PatientService::birthDate($request->only('date_of_birth', 'age')), null, false);

        return response()->json($this->patients->possibleDuplicates(
            Mobile::normalise($request->input('mobile')) ?: null, $request->input('name'), $birthDate, $request->integer('except') ?: null,
        )->map(fn (Patient $patient) => [
            'name' => $patient->name, 'code' => $patient->patient_code, 'mobile' => $patient->phoneLabel(),
            'age' => $patient->ageGender(), 'url' => route('patients.show', $patient), 'archived' => (bool) $patient->archived_at,
        ]));
    }

    public function create(Request $request): View
    {
        return view('patients.form', ['patient' => null, 'forVisit' => $request->user()->can('appointments.manage') && ($request->boolean('visit') || old('visit_type') !== null),
            'complaints' => LookupOption::query()->active()->where('group', 'complaint')->orderBy('sort_order')->pluck('value'),
            'conditions' => MedicalCondition::query()->active()->orderBy('sort_order')->get()]);
    }

    public function store(PatientRequest $request, VisitService $visits): RedirectResponse
    {
        $data = $request->validated();

        if (! $request->boolean('confirm_duplicate')) {
            $matches = $this->patients->possibleDuplicates($data['mobile'], $data['name'], PatientService::birthDate($data));
            if ($matches->isNotEmpty()) {
                return back()->withInput()->with('duplicates', $matches->map(fn (Patient $p) => [
                    'id' => $p->id, 'label' => "{$p->name} · {$p->patient_code} · {$p->phoneLabel()} · {$p->ageGender()}",
                ])->all());
            }
        }

        $visit = null;
        $patient = DB::transaction(function () use ($data, $request, $visits, &$visit): Patient {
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

            if ($request->filled('visit_type') && $request->user()->can('appointments.manage')) {
                $visit = $visits->checkIn($patient, $request->user(), VisitType::from($data['visit_type']), $data['complaint'] ?? null);
            }
            $this->patients->recordVitals($patient, $data, $request->user(), $visit);

            return $patient;
        });

        if ($visit) {
            return redirect()->route('invoices.create', [$patient, 'visit' => $visit->id])
                ->with('status', "{$patient->name} registered as {$patient->patient_code}. Token {$visit->token_number}.");
        }

        return redirect()->route('patients.show', $patient)->with('status', "{$patient->name} registered as {$patient->patient_code}.");
    }

    public function show(Request $request, Patient $patient, ConsultationService $consultations): View
    {
        AuditLog::record('viewed', 'Patient profile opened', $patient, $patient->id);
        $clinical = $request->user()->can('clinical.view');
        $patient->load(['latestHistory.conditions', 'latestHistory.recorder', 'latestVitals', 'consents' => fn ($q) => $q->latest('id')]);

        return view('patients.show', [
            'patient' => $patient,
            'clinical' => $clinical,
            'todayVisit' => $patient->visits()->whereDate('visit_date', today())->where('status', '!=', VisitStatus::Cancelled)->latest('id')->first(),
            'visits' => $patient->visits()->with(['invoices.items', 'invoices.payments', 'vitals'])->where('status', '!=', VisitStatus::Cancelled)->latest('visit_date')->latest('id')->limit(30)->get(),
            'outstanding' => $patient->outstandingBalance(),
            'deletable' => $request->user()->can('patients.delete') && ! $patient->hasRecords(),
            'appointments' => $patient->appointments()->with('treatment')->latest('starts_at')->limit(10)->get(),
            'followUps' => $patient->followUps()->latest('due_date')->limit(10)->get(),
            'invoices' => $patient->invoices()->latest('id')->limit(10)->get(),
            'vitals' => $patient->vitalSigns()->with('recorder')->latest('id')->limit(10)->get(),
            'histories' => $patient->medicalHistories()->with(['conditions', 'recorder'])->latest('id')->limit(10)->get(),
            'consultations' => $clinical ? $patient->consultations()->with(['followUp.appointment', 'diagnoses', 'treatments.teeth', 'prescriptions' => fn ($q) => $q->with('items')->whereNotNull('approved_at')])->latest('id')->get() : collect(),
            'treatments' => $clinical ? $patient->treatments()->with(['teeth', 'sessions'])->latest('id')->get() : collect(),
            'chart' => $clinical ? [...$consultations->chart($patient), 'showPrimary' => $patient->age() < 13] : null,
            'prescriptions' => $request->user()->can('prescriptions.print') ? $patient->prescriptions()->with('items')->whereNotNull('approved_at')->latest('id')->get() : collect(),
            'conditions' => MedicalCondition::query()->active()->orderBy('sort_order')->get(),
            'booking' => $request->user()->can('appointments.manage') ? [
                'treatments' => Treatment::query()->active()->orderBy('name')->get(['id', 'name', 'duration_minutes']), 'slotMinutes' => Setting::int('slot_minutes'),
                'returning' => $patient->visits()->where('status', VisitStatus::Completed)->exists(),
            ] : null,
        ]);
    }

    public function edit(Patient $patient): View
    {
        return view('patients.form', ['patient' => $patient, 'forVisit' => false, 'conditions' => collect()]);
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

    /** Only for a profile created by mistake. Once care, bookings or bills exist, it can only be archived. */
    public function destroy(Request $request, Patient $patient): RedirectResponse
    {
        $request->validate(['confirm_code' => ['required', Rule::in([$patient->patient_code])]], ['confirm_code.*' => 'Type the patient ID exactly to delete this profile.']);
        $this->patients->delete($patient);

        return redirect()->route('patients.index')->with('status', "{$patient->patient_code} deleted.");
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

    public function storeVitals(VitalSignRequest $request, Patient $patient): RedirectResponse
    {
        $visit = $patient->visits()->whereDate('visit_date', today())->where('status', '!=', VisitStatus::Cancelled)->latest('id')->first();
        if (! $this->patients->recordVitals($patient, $request->validated(), $request->user(), $visit)) {
            return back()->withErrors(['systolic' => 'Enter at least one reading.']);
        }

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
