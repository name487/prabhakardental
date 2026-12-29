<?php

namespace App\Models;

use App\Models\Concerns\AppendOnly;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;

class MedicalHistory extends Model
{
    use AppendOnly, Auditable;

    private const NONE = '/^none( known)?$/i';

    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'other_conditions' => 'encrypted',
            'other_allergies' => 'encrypted',
            'allergy_notes' => 'encrypted',
            'sensitivities' => 'encrypted',
            'sensitivity_notes' => 'encrypted',
            'current_medicines' => 'encrypted',
            'previous_medical_history' => 'encrypted',
            'previous_dental_history' => 'encrypted',
            'notes' => 'encrypted',
        ];
    }

    /** @return BelongsTo<Patient, $this> */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    /** @return BelongsTo<User, $this> */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /** @return BelongsToMany<MedicalCondition, $this> */
    public function conditions(): BelongsToMany
    {
        return $this->belongsToMany(MedicalCondition::class);
    }

    /** @return Collection<int, string> */
    public function allergyNames(): Collection
    {
        return $this->conditions->where('type', 'allergy')->pluck('name')
            ->merge($this->splitList($this->other_allergies))->values();
    }

    /** @return Collection<int, string> */
    public function conditionNames(): Collection
    {
        return $this->conditions->where('type', 'condition')->pluck('name')
            ->merge($this->splitList($this->other_conditions))->values();
    }

    /** @return list<string> */
    public function sensitivityNames(): array
    {
        return $this->splitList($this->sensitivities);
    }

    /** Whether the patient was asked and said they have no allergies. */
    public function deniesAllergies(): bool
    {
        return $this->allergyNames()->isEmpty() && preg_match(self::NONE, trim((string) $this->other_allergies)) === 1;
    }

    /** @return list<string> Entries that say "none" are an answer, not an item. */
    private function splitList(?string $text): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/[,;\n]+/', (string) $text) ?: []), fn (string $item) => $item !== '' && ! preg_match(self::NONE, $item)));
    }
}
