<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Enums\ConsultationStatus;
use App\Enums\FollowUpStatus;
use App\Enums\TreatmentStatus;
use App\Enums\VisitStatus;
use App\Models\Consultation;
use App\Models\Diagnosis;
use App\Models\FollowUp;
use App\Models\Patient;
use App\Models\PatientDiagnosis;
use App\Models\PatientTreatment;
use App\Models\ToothRecord;
use App\Models\Treatment;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ConsultationService
{
    public function __construct(private PrescriptionService $prescriptions, private BillingService $billing) {}

    public function ensureDraft(Consultation $consultation): void
    {
        if (! $consultation->isDraft()) {
            throw ValidationException::withMessages(['consultation' => 'This consultation is completed. Add an addendum instead.']);
        }
    }

    /**
     * @param  list<int>  $diagnosisIds
     * @param  list<int>  $teeth
     */
    public function addDiagnoses(Consultation $consultation, array $diagnosisIds, array $teeth, ?string $notes, User $user): void
    {
        $this->ensureDraft($consultation);

        DB::transaction(function () use ($consultation, $diagnosisIds, $teeth, $notes, $user): void {
            foreach (Diagnosis::query()->active()->findMany($diagnosisIds) as $diagnosis) {
                foreach ($teeth ?: [null] as $tooth) {
                    $consultation->diagnoses()->firstOrCreate(
                        ['diagnosis_id' => $diagnosis->id, 'tooth_number' => $tooth],
                        ['patient_id' => $consultation->patient_id, 'name' => $diagnosis->name, 'notes' => $notes, 'recorded_by' => $user->id],
                    );
                }
            }
        });
    }

    /**
     * Treatments priced per tooth become one record per tooth so each can progress separately.
     *
     * @param  array{treatment_ids: list<int>, teeth?: list<int>, status: string, treatment_date?: ?string, description?: ?string}  $data
     */
    public function addTreatments(Patient $patient, ?Consultation $consultation, array $data, User $user): void
    {
        DB::transaction(function () use ($patient, $consultation, $data, $user): void {
            $teeth = $data['teeth'] ?? [];
            foreach (Treatment::query()->active()->findMany($data['treatment_ids']) as $treatment) {
                foreach ($treatment->per_tooth && $teeth ? array_chunk($teeth, 1) : [$teeth] as $group) {
                    $status = TreatmentStatus::from($data['status']);
                    $record = $patient->treatments()->create([
                        'consultation_id' => $consultation?->id,
                        'treatment_id' => $treatment->id,
                        'name' => $treatment->name,
                        'description' => $data['description'] ?? null,
                        'treatment_date' => $data['treatment_date'] ?? null,
                        'charges' => $treatment->price,
                        'status' => $status,
                        'sessions_planned' => $treatment->default_sessions,
                        'completed_at' => $status === TreatmentStatus::Completed ? now() : null,
                        'created_by' => $user->id,
                    ]);
                    $record->teeth()->createMany(array_map(fn (int $tooth) => ['tooth_number' => $tooth], $group));
                    $this->billing->claimPrepaidLine($record, $consultation);
                }
            }
        });
    }

    /** @param array<string, mixed> $data */
    public function updateTreatment(PatientTreatment $treatment, array $data, User $user): void
    {
        DB::transaction(function () use ($treatment, $data, $user): void {
            $treatment = PatientTreatment::query()->lockForUpdate()->findOrFail($treatment->id);
            $status = isset($data['status']) ? TreatmentStatus::from($data['status']) : $treatment->status;
            $billed = $treatment->isBilled();

            if ($billed && isset($data['charges']) && round((float) $data['charges'], 2) !== round((float) $treatment->charges, 2)) {
                throw ValidationException::withMessages(['charges' => 'This treatment is already invoiced, so its charge cannot change.']);
            }
            if ($billed && $status === TreatmentStatus::Cancelled) {
                throw ValidationException::withMessages(['status' => 'This treatment is already invoiced. Ask the administrator to cancel the invoice first.']);
            }
            if (in_array($status, [TreatmentStatus::Completed, TreatmentStatus::Cancelled], true)) {
                $data['next_session_date'] = null;
            }
            if ($status === TreatmentStatus::Cancelled) {
                $data['follow_up_date'] = null;
            }

            $treatment->update([
                ...$data,
                'status' => $status,
                'completed_at' => $status === TreatmentStatus::Completed ? ($treatment->completed_at ?? now()) : null,
            ]);
            $this->billing->claimPrepaidLine($treatment, $treatment->consultation);
            $this->syncFollowUp(
                ['patient_treatment_id' => $treatment->id], $treatment->patient_id,
                $treatment->follow_up_date?->toDateString(), 'Follow-up: '.$treatment->name, $user,
            );
        });
    }

    /** @param array{performed_on: string, notes?: ?string, next_session_date?: ?string} $data */
    public function addSession(PatientTreatment $treatment, ?Consultation $consultation, array $data, User $user): void
    {
        DB::transaction(function () use ($treatment, $consultation, $data, $user): void {
            $treatment = PatientTreatment::query()->lockForUpdate()->findOrFail($treatment->id);
            if (! in_array($treatment->status, TreatmentStatus::open(), true)) {
                throw ValidationException::withMessages(['session' => 'This treatment is '.mb_strtolower($treatment->status->label()).'.']);
            }
            $number = (int) $treatment->sessions()->max('session_number') + 1;
            $treatment->sessions()->create([
                'consultation_id' => $consultation?->id,
                'session_number' => $number,
                'performed_on' => $data['performed_on'],
                'notes' => $data['notes'] ?? null,
                'recorded_by' => $user->id,
            ]);
            $treatment->update([
                'status' => TreatmentStatus::InProgress,
                'treatment_date' => $treatment->sessions()->min('performed_on'),
                'next_session_date' => $data['next_session_date'] ?? null,
                'sessions_planned' => max($treatment->sessions_planned, $number),
            ]);
        });
    }

    public function complete(Consultation $consultation, User $doctor): void
    {
        DB::transaction(function () use ($consultation, $doctor): void {
            $consultation = Consultation::query()->lockForUpdate()->findOrFail($consultation->id);
            $this->ensureDraft($consultation);

            if ($consultation->diagnoses()->doesntExist()) {
                throw ValidationException::withMessages(['diagnosis' => 'Add a diagnosis before saving the visit.']);
            }

            $draft = $this->prescriptions->draft($consultation);
            if ($draft) {
                $draft->follow_up_date = $consultation->follow_up_date;
                $draft->save();
                if ($draft->items()->doesntExist() && ! $draft->clinical_advice && ! $draft->special_instructions) {
                    $draft->delete();
                } else {
                    $this->prescriptions->approve($draft, $doctor);
                }
            }

            $consultation->update(['status' => ConsultationStatus::Completed, 'completed_at' => now()]);
            $consultation->visit->update(['status' => VisitStatus::Completed, 'completed_at' => now()]);
            $consultation->visit->appointment?->update(['status' => AppointmentStatus::Completed]);

            FollowUp::query()->where('patient_id', $consultation->patient_id)->where('status', FollowUpStatus::Pending)
                ->whereDate('due_date', '<=', today())->get()
                ->each->update(['status' => FollowUpStatus::Completed, 'completed_at' => now()]);

            $this->syncFollowUp(
                ['consultation_id' => $consultation->id], $consultation->patient_id,
                $consultation->follow_up_date?->toDateString(), $consultation->follow_up_reason ?: 'Follow-up consultation', $doctor,
            );
        });
    }

    /** @param array<string, int> $source */
    private function syncFollowUp(array $source, int $patientId, ?string $date, string $reason, User $user): void
    {
        $open = FollowUp::query()->where($source)->whereIn('status', FollowUpStatus::open())->latest('id')->first();

        if (! $date) {
            if ($open?->status === FollowUpStatus::Pending) {
                $open->update(['status' => FollowUpStatus::Cancelled]);
            }

            return;
        }

        if ($open) {
            $open->update(['due_date' => $date]);

            return;
        }

        if (! FollowUp::query()->where($source)->whereDate('due_date', $date)->exists()) {
            FollowUp::create([
                ...$source, 'patient_id' => $patientId, 'due_date' => $date, 'reason' => mb_substr($reason, 0, 250),
                'status' => FollowUpStatus::Pending, 'created_by' => $user->id,
            ]);
        }
    }

    /**
     * Everything the dental chart shows: latest condition per tooth with its history, diagnoses and treatments.
     *
     * @return array{teeth: object, toothDiagnoses: object, treatments: Collection<int, array<string, mixed>>}
     */
    public function chart(Patient $patient, ?Consultation $consultation = null): array
    {
        $treatments = $patient->treatments()->with(['teeth', 'sessions'])->latest('id')->get();
        $billed = $patient->treatments()->unbilled()->pluck('id')->flip();
        $records = $patient->toothRecords()->with('condition')->latest('id')->get()->groupBy('tooth_number');
        $diagnoses = $patient->diagnoses()->latest('id')->get();

        return [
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
                'billed' => ! $billed->has($t->id), 'current' => $consultation !== null && $t->consultation_id === $consultation->id,
                'sessions' => $t->sessions->map(fn ($s) => ['number' => $s->session_number, 'date' => $s->performed_on->format('d M Y'), 'notes' => $s->notes])->values(),
            ])->values(),
        ];
    }
}
