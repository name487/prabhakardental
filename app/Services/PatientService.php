<?php

namespace App\Services;

use App\Models\MedicalHistory;
use App\Models\Patient;
use App\Models\User;
use App\Models\Visit;
use App\Models\VitalSign;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PatientService
{
    public const VITAL_FIELDS = ['systolic', 'diastolic', 'pulse', 'temperature', 'oxygen_saturation', 'blood_sugar', 'weight', 'height'];

    public const HISTORY_FIELDS = [
        'other_conditions', 'other_allergies', 'allergy_notes', 'sensitivities', 'sensitivity_notes', 'current_medicines',
        'previous_medical_history', 'previous_dental_history', 'notes',
    ];

    public function __construct(private SequenceService $sequences) {}

    /** @param array<string, mixed> $data */
    public function register(array $data, User $user): Patient
    {
        return DB::transaction(function () use ($data, $user): Patient {
            $patient = Patient::create([
                ...$this->demographics($data),
                'patient_code' => $this->sequences->patientCode(),
                'created_by' => $user->id,
            ]);
            $this->recordHistory($patient, $data, $user, onlyIfFilled: true);

            return $patient;
        });
    }

    /** @param array<string, mixed> $data */
    public function update(Patient $patient, array $data): void
    {
        $patient->update($this->demographics($data));
    }

    /**
     * Patients who may be the same person: same mobile, or same name with a birth year within two years.
     *
     * @return Collection<int, Patient>
     */
    public function possibleDuplicates(?string $mobile, ?string $name, ?Carbon $birthDate = null, ?int $exceptId = null): Collection
    {
        $name = mb_strtolower(trim((string) $name));

        return Patient::query()
            ->when($exceptId, fn (Builder $query) => $query->whereKeyNot($exceptId))
            ->where(function (Builder $query) use ($mobile, $name, $birthDate) {
                $query->whereRaw('1 = 0');
                if ($mobile) {
                    $query->orWhere('mobile', $mobile);
                }
                if ($name !== '' && $birthDate) {
                    $query->orWhere(fn (Builder $inner) => $inner
                        ->whereRaw('lower(name) = ?', [$name])
                        ->whereBetween('date_of_birth', [
                            $birthDate->copy()->subYears(2)->toDateString(), $birthDate->copy()->addYears(2)->toDateString(),
                        ]));
                }
            })
            ->limit(5)->get();
    }

    /**
     * Saves a new version of the medical history. Earlier versions are never altered.
     *
     * @param  array<string, mixed>  $data
     */
    public function recordHistory(Patient $patient, array $data, User $user, bool $onlyIfFilled = false): ?MedicalHistory
    {
        $conditions = array_unique(array_map('intval', $data['condition_ids'] ?? []));
        $fields = Arr::only($data, self::HISTORY_FIELDS);

        if ($onlyIfFilled && $conditions === [] && array_filter($fields) === []) {
            return null;
        }

        return DB::transaction(function () use ($patient, $fields, $conditions, $user): MedicalHistory {
            $history = $patient->medicalHistories()->create([...$fields, 'recorded_by' => $user->id]);
            $history->conditions()->attach($conditions);

            return $history;
        });
    }

    /**
     * Saves one set of readings, or nothing when no reading was entered.
     *
     * @param  array<string, mixed>  $data
     */
    public function recordVitals(Patient $patient, array $data, User $user, ?Visit $visit = null): ?VitalSign
    {
        $readings = array_filter(Arr::only($data, self::VITAL_FIELDS), fn ($value) => $value !== null && $value !== '');

        return $readings === [] ? null : $patient->vitalSigns()->create([...$readings, 'visit_id' => $visit?->id, 'recorded_by' => $user->id]);
    }

    /** Removes a profile that was registered by mistake, together with its registration details. */
    public function delete(Patient $patient): void
    {
        DB::transaction(function () use ($patient): void {
            $patient = Patient::query()->lockForUpdate()->findOrFail($patient->id);
            if ($patient->hasRecords()) {
                throw ValidationException::withMessages(['confirm_code' => 'This patient has visits, appointments or bills, so the profile can only be archived.']);
            }
            // Query deletes, because the models themselves refuse to remove clinical history.
            DB::table('medical_condition_medical_history')->whereIn('medical_history_id', $patient->medicalHistories()->select('id'))->delete();
            $patient->medicalHistories()->delete();
            $patient->vitalSigns()->delete();
            $patient->consents()->delete();
            $patient->delete();
        });
    }

    /** @param array<string, mixed> $data */
    public static function birthDate(array $data): ?Carbon
    {
        if (! empty($data['date_of_birth'])) {
            return Carbon::parse($data['date_of_birth']);
        }

        return isset($data['age']) && is_numeric($data['age']) ? today()->subYears((int) $data['age']) : null;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function demographics(array $data): array
    {
        $fields = Arr::only($data, [
            'name', 'mobile', 'gender', 'registered_on', 'address', 'email', 'blood_group',
            'emergency_contact_name', 'emergency_contact_phone', 'guardian_name', 'guardian_relation', 'guardian_phone',
        ]);
        $fields['date_of_birth'] = self::birthDate($data);
        $fields['dob_is_estimated'] = empty($data['date_of_birth']);

        return $fields;
    }
}
