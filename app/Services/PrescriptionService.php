<?php

namespace App\Services;

use App\Enums\PrescriptionStatus;
use App\Enums\TreatmentStatus;
use App\Models\AuditLog;
use App\Models\Consultation;
use App\Models\Medicine;
use App\Models\Patient;
use App\Models\PatientTreatment;
use App\Models\Prescription;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PrescriptionService
{
    public function __construct(private SequenceService $sequences) {}

    public function draft(Consultation $consultation): ?Prescription
    {
        return $consultation->prescriptions()->where('status', PrescriptionStatus::Draft)->first();
    }

    /** @param array<string, mixed> $data */
    public function saveDraft(Consultation $consultation, array $data): Prescription
    {
        return DB::transaction(function () use ($consultation, $data): Prescription {
            Consultation::query()->lockForUpdate()->findOrFail($consultation->id);
            $draft = $this->draft($consultation);

            if (! $draft) {
                if (! $consultation->isDraft()) {
                    throw ValidationException::withMessages(['prescription' => 'Start a revision before changing an approved prescription.']);
                }
                $draft = $consultation->prescriptions()->create([
                    'prescription_number' => $this->sequences->prescriptionNumber(),
                    'patient_id' => $consultation->patient_id,
                    'doctor_id' => $consultation->doctor_id,
                    'version' => 1,
                    'status' => PrescriptionStatus::Draft,
                ]);
            }

            $draft->update([
                'clinical_advice' => $data['clinical_advice'] ?? null,
                'special_instructions' => $data['special_instructions'] ?? null,
                'follow_up_date' => $data['follow_up_date'] ?? null,
                'allergy_acknowledged' => (bool) ($data['allergy_acknowledged'] ?? false),
            ]);
            $draft->items()->delete();
            foreach (array_values($data['items'] ?? []) as $order => $item) {
                $medicine = Medicine::query()->findOrFail($item['medicine_id']);
                $draft->items()->create([
                    'medicine_id' => $medicine->id,
                    'name' => $medicine->name,
                    'strength' => $medicine->strength,
                    'form' => $medicine->form,
                    'dosage' => $item['dosage'] ?? null,
                    'frequency' => $item['frequency'] ?? null,
                    'duration' => $item['duration'] ?? null,
                    'food_timing' => $item['food_timing'] ?? null,
                    'instructions' => $item['instructions'] ?? null,
                    'sort_order' => $order,
                ]);
            }

            return $draft;
        });
    }

    public function approve(Prescription $prescription, User $doctor): void
    {
        DB::transaction(function () use ($prescription, $doctor): void {
            $prescription = Prescription::query()->lockForUpdate()->with(['items.medicine', 'consultation.diagnoses', 'patient'])->findOrFail($prescription->id);
            if ($prescription->status !== PrescriptionStatus::Draft) {
                throw ValidationException::withMessages(['prescription' => 'This prescription is already approved.']);
            }
            if ($prescription->items->contains(fn ($item) => ! $item->dosage || ! $item->frequency || ! $item->duration)) {
                throw ValidationException::withMessages(['prescription' => 'Choose dosage, frequency and duration for every medicine.']);
            }
            $warnings = $this->allergyWarnings($prescription->patient, $prescription->items->pluck('medicine')->filter()->all());
            if ($warnings !== [] && ! $prescription->allergy_acknowledged) {
                throw ValidationException::withMessages(['prescription' => implode(' ', $warnings).' Remove the medicine or confirm you have reviewed the allergy.']);
            }

            $prescription->consultation->prescriptions()->where('status', PrescriptionStatus::Approved)->get()
                ->each->update(['status' => PrescriptionStatus::Superseded]);
            $prescription->update([
                'status' => PrescriptionStatus::Approved,
                'diagnosis_text' => $this->diagnosisText($prescription->consultation),
                'allergy_text' => $prescription->patient->loadMissing('latestHistory')->latestHistory?->allergyNames()->implode(', '),
                'treatment_text' => $this->treatmentText($prescription->consultation),
                'approved_at' => now(),
                'approved_by' => $doctor->id,
            ]);
            AuditLog::record('approved', 'Prescription '.$prescription->prescription_number.' approved', $prescription, $prescription->patient_id, [
                'medicines' => ['new' => $prescription->items->map(fn ($item) => trim("{$item->name} {$item->strength} | {$item->dosage} | {$item->frequency} | {$item->duration}"))->all()],
            ]);
        });
    }

    /** Copies an approved prescription into a new draft version; the original stays on record. */
    public function revise(Prescription $prescription, string $reason): Prescription
    {
        return DB::transaction(function () use ($prescription, $reason): Prescription {
            $consultation = Consultation::query()->lockForUpdate()->findOrFail($prescription->consultation_id);
            if ($prescription->refresh()->status !== PrescriptionStatus::Approved || $this->draft($consultation)) {
                throw ValidationException::withMessages(['prescription' => 'Only the current approved prescription can be revised, one revision at a time.']);
            }

            $version = (int) $consultation->prescriptions()->max('version') + 1;
            $copy = $prescription->replicate(['approved_at', 'approved_by', 'allergy_acknowledged']);
            $copy->fill([
                'prescription_number' => preg_replace('/-R\d+$/', '', $prescription->prescription_number).'-R'.($version - 1),
                'version' => $version,
                'status' => PrescriptionStatus::Draft,
                'revision_reason' => $reason,
                'allergy_acknowledged' => false,
            ])->save();
            foreach ($prescription->items as $item) {
                $copy->items()->create($item->only(['medicine_id', 'name', 'strength', 'form', 'dosage', 'frequency', 'duration', 'food_timing', 'instructions', 'sort_order']));
            }

            return $copy;
        });
    }

    public function discardRevision(Prescription $prescription): void
    {
        DB::transaction(function () use ($prescription): void {
            if ($prescription->status !== PrescriptionStatus::Draft || $prescription->version === 1) {
                throw ValidationException::withMessages(['prescription' => 'Only an unapproved revision can be discarded.']);
            }
            $prescription->items()->delete();
            $prescription->delete();
        });
    }

    /**
     * Compares recorded allergies with the keywords kept against each medicine. A blank result is not a safety guarantee.
     *
     * @param  iterable<Medicine>  $medicines
     * @return list<string>
     */
    public function allergyWarnings(Patient $patient, iterable $medicines): array
    {
        $allergies = $patient->latestHistory?->load('conditions')->allergyNames() ?? collect();
        $warnings = [];

        foreach ($medicines as $medicine) {
            $words = [...$medicine->allergyKeywordList(), mb_strtolower($medicine->name)];
            foreach ($allergies as $allergy) {
                $needle = mb_strtolower($allergy);
                foreach ([...$words, ...$this->familyNames($words)] as $word) {
                    if (str_contains($needle, $word) || (mb_strlen($needle) >= 4 && str_contains($word, $needle))) {
                        $warnings[] = "Recorded allergy \"{$allergy}\" may conflict with {$medicine->name}.";
                        break;
                    }
                }
            }
        }

        return array_values(array_unique($warnings));
    }

    /**
     * What allergies to this medicine's drug family are usually called.
     *
     * @param  list<string>  $words
     * @return list<string>
     */
    private function familyNames(array $words): array
    {
        return collect(config('clinic.allergy_families'))
            ->filter(fn (array $family) => collect($words)->contains(fn (string $word) => Str::contains($word, $family['medicines'])))
            ->flatMap(fn (array $family) => $family['allergy'])->values()->all();
    }

    /** Treatments worked on or planned at this consultation, for the printed prescription. */
    public function treatmentText(Consultation $consultation): string
    {
        return $consultation->treatments()->with('teeth')->where('status', '!=', TreatmentStatus::Cancelled)->oldest('id')->get()
            ->map(fn (PatientTreatment $t) => $t->name.($t->teethLabel() ? " (tooth {$t->teethLabel()})" : '').': '.mb_strtolower($t->status->label()))->implode("\n");
    }

    public function diagnosisText(Consultation $consultation): string
    {
        return $consultation->diagnoses->groupBy('name')->map(function ($rows, string $name) {
            $teeth = $rows->pluck('tooth_number')->filter()->sort()->implode(', ');

            return $teeth === '' ? $name : "{$name} (tooth {$teeth})";
        })->implode('; ');
    }
}
