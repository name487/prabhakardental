<?php

namespace App\Http\Controllers;

use App\Enums\FoodTiming;
use App\Enums\PrescriptionStatus;
use App\Enums\TreatmentStatus;
use App\Models\AuditLog;
use App\Models\Consultation;
use App\Models\Diagnosis;
use App\Models\LookupOption;
use App\Models\Medicine;
use App\Models\PatientDiagnosis;
use App\Models\PatientTreatment;
use App\Models\Prescription;
use App\Models\PrescriptionTemplate;
use App\Models\Setting;
use App\Models\ToothCondition;
use App\Models\ToothRecord;
use App\Models\Treatment;
use App\Services\ConsultationService;
use App\Services\PrescriptionService;
use App\Support\Teeth;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * The consultation screen. Every change returns the full screen state, so the page never drifts from the database.
 */
class ConsultationController extends Controller
{
    public function __construct(private ConsultationService $consultations, private PrescriptionService $prescriptions) {}

    public function show(Consultation $consultation): View
    {
        $patient = $consultation->patient->load(['latestHistory.conditions', 'latestVitals']);
        AuditLog::record('viewed', 'Consultation opened', $consultation, $patient->id);

        return view('consultations.show', [
            'consultation' => $consultation->load(['visit.invoices', 'addenda.recorder', 'followUp.appointment', 'doctor']),
            'patient' => $patient,
            'past' => $patient->consultations()->with(['diagnoses', 'prescriptions' => fn ($q) => $q->with('items')->where('status', PrescriptionStatus::Approved)])
                ->whereKeyNot($consultation->id)->latest('id')->get(),
            'invoices' => $patient->invoices()->latest('id')->limit(10)->get(),
            'appointments' => $patient->appointments()->with('treatment')->where('starts_at', '>=', now())->orderBy('starts_at')->get(),
            'booking' => ['treatments' => Treatment::query()->active()->orderBy('name')->get(['id', 'name', 'duration_minutes']), 'slotMinutes' => Setting::int('slot_minutes')],
            'config' => [
                'base' => route('consultations.show', $consultation),
                'state' => $this->state($consultation),
                'permanent' => Teeth::permanent(),
                'primary' => Teeth::primary(),
                'showPrimary' => $patient->age() < 13,
                'diagnoses' => Diagnosis::query()->active()->orderBy('category')->orderBy('name')->get(['id', 'name', 'category']),
                'treatments' => Treatment::query()->active()->orderBy('category')->orderBy('name')->get(['id', 'name', 'category', 'price', 'per_tooth', 'default_sessions']),
                'toothConditions' => ToothCondition::query()->active()->orderBy('sort_order')->get(['id', 'name', 'symbol', 'color']),
                'medicines' => Medicine::query()->active()->orderBy('name')->get()->map(fn (Medicine $m) => [
                    'id' => $m->id, 'label' => $m->label(), 'category' => $m->category, 'dosage' => $m->dosage, 'frequency' => $m->frequency,
                    'duration' => $m->duration, 'food_timing' => $m->food_timing?->value, 'instructions' => $m->instructions,
                ]),
                'templates' => PrescriptionTemplate::query()->active()->orderBy('name')->get(['id', 'name', 'clinical_advice', 'items']),
                'options' => LookupOption::query()->active()->orderBy('sort_order')->orderBy('id')->get()->groupBy('group')->map->pluck('value'),
                'foodTimings' => collect(FoodTiming::cases())->map(fn ($t) => ['value' => $t->value, 'label' => $t->label()]),
                'statuses' => collect(TreatmentStatus::cases())->map(fn ($s) => ['value' => $s->value, 'label' => $s->label()]),
                'today' => today()->toDateString(),
            ],
        ]);
    }

    public function details(Request $request, Consultation $consultation): JsonResponse
    {
        $this->consultations->ensureDraft($consultation);
        $consultation->update($request->validate([
            'complaint' => ['nullable', 'string', 'max:2000'],
            'findings' => ['nullable', 'string', 'max:5000'],
            'treatment_plan' => ['nullable', 'string', 'max:3000'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'follow_up_date' => ['nullable', 'date', 'after:today'],
            'follow_up_reason' => ['nullable', 'string', 'max:200'],
        ]));

        return $this->respond($consultation);
    }

    public function addDiagnoses(Request $request, Consultation $consultation): JsonResponse
    {
        $data = $request->validate([
            'diagnosis_ids' => ['required', 'array', 'min:1'], 'diagnosis_ids.*' => ['integer'],
            ...$this->teethRules(), 'notes' => ['nullable', 'string', 'max:1000'],
        ]);
        $this->consultations->addDiagnoses($consultation, $data['diagnosis_ids'], $data['teeth'] ?? [], $data['notes'] ?? null, $request->user());

        return $this->respond($consultation);
    }

    /** Adds a diagnosis to the library and to this patient in one step. */
    public function customDiagnosis(Request $request, Consultation $consultation): JsonResponse
    {
        $this->consultations->ensureDraft($consultation);
        $data = $request->validate(['name' => ['required', 'string', 'max:150'], ...$this->teethRules()]);
        $diagnosis = Diagnosis::query()->whereRaw('lower(name) = ?', [mb_strtolower(trim($data['name']))])->first()
            ?? Diagnosis::create(['name' => trim($data['name']), 'category' => 'Custom', 'is_active' => true]);
        if (! $diagnosis->is_active) {
            $diagnosis->update(['is_active' => true]);
        }
        $this->consultations->addDiagnoses($consultation, [$diagnosis->id], $data['teeth'] ?? [], null, $request->user());

        return $this->respond($consultation, ['diagnosis' => $diagnosis->only(['id', 'name', 'category'])]);
    }

    public function removeDiagnosis(Consultation $consultation, PatientDiagnosis $diagnosis): JsonResponse
    {
        $this->consultations->ensureDraft($consultation);
        abort_unless($diagnosis->consultation_id === $consultation->id, 404);
        $diagnosis->delete();

        return $this->respond($consultation);
    }

    public function recordTeeth(Request $request, Consultation $consultation): JsonResponse
    {
        $this->consultations->ensureDraft($consultation);
        $data = $request->validate([
            'teeth' => ['required', 'array', 'min:1'], 'teeth.*' => ['integer', Rule::in(Teeth::all())],
            'tooth_condition_id' => ['required', 'integer', Rule::exists('tooth_conditions', 'id')->where('is_active', true)],
            'surfaces' => ['array'], 'surfaces.*' => [Rule::in(['M', 'D', 'O', 'B', 'L'])],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);
        foreach (array_unique($data['teeth']) as $tooth) {
            $consultation->toothRecords()->create([
                'patient_id' => $consultation->patient_id, 'tooth_number' => $tooth, 'tooth_condition_id' => $data['tooth_condition_id'],
                'surfaces' => ($data['surfaces'] ?? []) ?: null, 'notes' => $data['notes'] ?? null, 'recorded_by' => $request->user()->id,
            ]);
        }

        return $this->respond($consultation);
    }

    public function addTreatments(Request $request, Consultation $consultation): JsonResponse
    {
        $this->consultations->ensureDraft($consultation);
        $data = $request->validate([
            'treatment_ids' => ['required', 'array', 'min:1'], 'treatment_ids.*' => ['integer'],
            ...$this->teethRules(),
            'status' => ['required', Rule::enum(TreatmentStatus::class)->except(TreatmentStatus::Cancelled)],
            'treatment_date' => ['nullable', 'date'], 'description' => ['nullable', 'string', 'max:1000'],
        ]);
        $this->consultations->addTreatments($consultation->patient, $consultation, $data, $request->user());

        return $this->respond($consultation);
    }

    public function updateTreatment(Request $request, Consultation $consultation, PatientTreatment $treatment): JsonResponse
    {
        abort_unless($treatment->patient_id === $consultation->patient_id, 404);
        $this->consultations->updateTreatment($treatment, $request->validate([
            'status' => ['sometimes', Rule::enum(TreatmentStatus::class)],
            'charges' => ['sometimes', 'required', 'numeric', 'between:0,9999999'],
            'description' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'treatment_date' => ['sometimes', 'nullable', 'date'],
            'next_session_date' => ['sometimes', 'nullable', 'date'],
            'follow_up_date' => ['sometimes', 'nullable', 'date'],
            'sessions_planned' => ['sometimes', 'required', 'integer', 'between:1,100'],
        ]), $request->user());

        return $this->respond($consultation);
    }

    public function addSession(Request $request, Consultation $consultation, PatientTreatment $treatment): JsonResponse
    {
        abort_unless($treatment->patient_id === $consultation->patient_id, 404);
        $this->consultations->addSession($treatment, $consultation->isDraft() ? $consultation : null, $request->validate([
            'performed_on' => ['required', 'date', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'next_session_date' => ['nullable', 'date', 'after_or_equal:performed_on'],
        ]), $request->user());

        return $this->respond($consultation);
    }

    public function savePrescription(Request $request, Consultation $consultation): JsonResponse
    {
        $this->prescriptions->saveDraft($consultation, $request->validate([
            'items' => ['array', 'max:30'],
            'items.*.medicine_id' => ['required', 'integer', 'exists:medicines,id'],
            'items.*.dosage' => ['nullable', 'string', 'max:80'],
            'items.*.frequency' => ['nullable', 'string', 'max:80'],
            'items.*.duration' => ['nullable', 'string', 'max:80'],
            'items.*.food_timing' => ['nullable', Rule::enum(FoodTiming::class)],
            'items.*.instructions' => ['nullable', 'string', 'max:250'],
            'clinical_advice' => ['nullable', 'string', 'max:3000'],
            'special_instructions' => ['nullable', 'string', 'max:3000'],
            'follow_up_date' => ['nullable', 'date'],
            'allergy_acknowledged' => ['boolean'],
        ]));

        return $this->respond($consultation);
    }

    public function complete(Request $request, Consultation $consultation): JsonResponse
    {
        $request->validate(['reviewed' => ['accepted']], ['reviewed.accepted' => 'Confirm that you have reviewed the diagnosis and prescription.']);
        $this->consultations->complete($consultation, $request->user());

        return $this->respond($consultation->refresh());
    }

    public function addAddendum(Request $request, Consultation $consultation): RedirectResponse
    {
        abort_if($consultation->isDraft(), 409, 'The consultation is still open for editing.');
        $data = $request->validate(['body' => ['required', 'string', 'max:5000']]);
        $consultation->addenda()->create([...$data, 'recorded_by' => $request->user()->id]);

        return back()->with('status', 'Addendum added.');
    }

    /** @param array<string, mixed> $extra */
    private function respond(Consultation $consultation, array $extra = []): JsonResponse
    {
        return response()->json(['state' => $this->state($consultation), ...$extra]);
    }

    /** @return array<string, mixed> */
    private function state(Consultation $consultation): array
    {
        $patient = $consultation->patient;
        $treatments = $patient->treatments()->with(['teeth', 'sessions'])->latest('id')->get();
        $billed = $patient->treatments()->unbilled()->pluck('id')->flip();
        $prescriptions = $consultation->prescriptions()->with('items.medicine')->latest('version')->get();
        $draft = $prescriptions->firstWhere('status', PrescriptionStatus::Draft);

        $records = $patient->toothRecords()->with('condition')->latest('id')->get()->groupBy('tooth_number');
        $diagnoses = $patient->diagnoses()->latest('id')->get();

        return [
            'draft' => $consultation->isDraft(),
            'details' => [
                'complaint' => $consultation->complaint, 'findings' => $consultation->findings, 'treatment_plan' => $consultation->treatment_plan, 'notes' => $consultation->notes,
                'follow_up_date' => $consultation->follow_up_date?->toDateString(), 'follow_up_reason' => $consultation->follow_up_reason,
            ],
            'diagnoses' => $diagnoses->where('consultation_id', $consultation->id)->sortBy('id')->map(fn (PatientDiagnosis $d) => [
                'id' => $d->id, 'name' => $d->name, 'tooth' => $d->tooth_number, 'notes' => $d->notes,
            ])->values(),
            'teeth' => (object) $records->map(fn ($rows) => [
                'color' => $rows[0]->condition->color, 'symbol' => $rows[0]->condition->symbol, 'condition' => $rows[0]->condition->name,
                'history' => $rows->map(fn (ToothRecord $r) => [
                    'date' => $r->created_at->format('d M Y'), 'condition' => $r->condition->name,
                    'surfaces' => implode('', $r->surfaces ?? []), 'notes' => $r->notes,
                ])->values(),
            ])->all(),
            'toothDiagnoses' => (object) $diagnoses->whereNotNull('tooth_number')->groupBy('tooth_number')->map(fn ($rows) => $rows->map(fn (PatientDiagnosis $d) => [
                'date' => $d->created_at->format('d M Y'), 'name' => $d->name,
            ])->values())->all(),
            'treatments' => $treatments->map(fn (PatientTreatment $t) => [
                'id' => $t->id, 'name' => $t->name, 'description' => $t->description, 'teeth' => $t->teeth->pluck('tooth_number')->sort()->values(),
                'treatment_date' => $t->treatment_date?->toDateString(), 'charges' => $t->charges, 'status' => $t->status->value,
                'status_label' => $t->status->label(), 'sessions_planned' => $t->sessions_planned,
                'next_session_date' => $t->next_session_date?->toDateString(), 'follow_up_date' => $t->follow_up_date?->toDateString(),
                'billed' => ! $billed->has($t->id), 'current' => $t->consultation_id === $consultation->id,
                'sessions' => $t->sessions->map(fn ($s) => ['number' => $s->session_number, 'date' => $s->performed_on->format('d M Y'), 'notes' => $s->notes])->values(),
            ])->values(),
            'prescription' => $draft ? $this->prescription($draft) : null,
            'prescriptions' => $prescriptions->where('status', '!=', PrescriptionStatus::Draft)->map(fn (Prescription $p) => $this->prescription($p))->values(),
            'warnings' => $draft ? $this->prescriptions->allergyWarnings($patient->loadMissing('latestHistory'), $draft->items->pluck('medicine')->filter()) : [],
            'diagnosisText' => $this->prescriptions->diagnosisText($consultation->load('diagnoses')),
        ];
    }

    /** @return array<string, mixed> */
    private function prescription(Prescription $prescription): array
    {
        return [
            'id' => $prescription->id, 'number' => $prescription->prescription_number, 'version' => $prescription->version,
            'status' => $prescription->status->label(), 'reason' => $prescription->revision_reason,
            'approved_at' => $prescription->approved_at?->format('d M Y, h:i A'),
            'clinical_advice' => $prescription->clinical_advice, 'special_instructions' => $prescription->special_instructions,
            'follow_up_date' => $prescription->follow_up_date?->toDateString(), 'allergy_acknowledged' => $prescription->allergy_acknowledged,
            'pdf' => route('prescriptions.pdf', $prescription),
            'items' => $prescription->items->map(fn ($item) => [
                'medicine_id' => $item->medicine_id, 'label' => trim("{$item->name} {$item->strength} ".($item->form ? "({$item->form})" : '')),
                'dosage' => $item->dosage, 'frequency' => $item->frequency, 'duration' => $item->duration,
                'food_timing' => $item->food_timing?->value, 'instructions' => $item->instructions,
            ])->values(),
        ];
    }

    /** @return array<string, list<mixed>> */
    private function teethRules(): array
    {
        return ['teeth' => ['array', 'max:32'], 'teeth.*' => ['integer', 'distinct', Rule::in(Teeth::all())]];
    }
}
