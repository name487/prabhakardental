<?php

namespace App\Models;

use App\Models\Concerns\AppendOnly;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VitalSign extends Model
{
    use AppendOnly, Auditable;

    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'notes' => 'encrypted',
            'temperature' => 'decimal:1',
            'weight' => 'decimal:1',
            'height' => 'decimal:1',
        ];
    }

    /** @return BelongsTo<Patient, $this> */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    /** @return BelongsTo<Visit, $this> */
    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class);
    }

    /** @return BelongsTo<User, $this> */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /** All readings on one line. */
    public function summary(): string
    {
        return collect([
            $this->bloodPressure() ? "BP {$this->bloodPressure()} mmHg" : null, $this->pulse ? "Pulse {$this->pulse}/min" : null,
            $this->temperature ? "Temp {$this->temperature} °F" : null, $this->oxygen_saturation ? "SpO₂ {$this->oxygen_saturation}%" : null,
            $this->blood_sugar ? "Sugar {$this->blood_sugar} mg/dL" : null, $this->weight ? "Weight {$this->weight} kg" : null,
            $this->height ? "Height {$this->height} cm" : null,
        ])->filter()->implode(' · ');
    }

    public function bloodPressure(): ?string
    {
        return $this->systolic && $this->diastolic ? "{$this->systolic}/{$this->diastolic}" : null;
    }
}
