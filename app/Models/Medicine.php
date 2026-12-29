<?php

namespace App\Models;

use App\Enums\FoodTiming;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Medicine extends Model
{
    use Auditable;

    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'food_timing' => FoodTiming::class,
            'is_active' => 'boolean',
        ];
    }

    /** @param Builder<self> $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function label(): string
    {
        return trim(collect([$this->name, $this->strength, $this->form ? "({$this->form})" : null])->filter()->implode(' '));
    }

    /** @return array<string, mixed> What the prescription editor needs. */
    public function forPrescribing(): array
    {
        return [
            'id' => $this->id, 'label' => $this->label(), 'category' => $this->category, 'dosage' => $this->dosage, 'frequency' => $this->frequency,
            'duration' => $this->duration, 'food_timing' => $this->food_timing?->value, 'instructions' => $this->instructions,
        ];
    }

    /** @return list<string> */
    public function allergyKeywordList(): array
    {
        return array_values(array_filter(array_map(
            fn (string $word) => mb_strtolower(trim($word)),
            explode(',', (string) $this->allergy_keywords),
        )));
    }
}
