<?php

namespace App\Models;

use App\Enums\ConsultationStatus;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Consultation extends Model
{
    use Auditable;

    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => ConsultationStatus::class,
            'complaint' => 'encrypted',
            'findings' => 'encrypted',
            'treatment_plan' => 'encrypted',
            'notes' => 'encrypted',
            'follow_up_date' => 'date',
            'completed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Visit, $this> */
    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class);
    }

    /** @return BelongsTo<Patient, $this> */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    /** @return BelongsTo<User, $this> */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'doctor_id');
    }

    /** @return HasMany<PatientDiagnosis, $this> */
    public function diagnoses(): HasMany
    {
        return $this->hasMany(PatientDiagnosis::class)->orderBy('id');
    }

    /** @return HasMany<PatientTreatment, $this> */
    public function treatments(): HasMany
    {
        return $this->hasMany(PatientTreatment::class)->orderBy('id');
    }

    /** @return HasMany<Prescription, $this> */
    public function prescriptions(): HasMany
    {
        return $this->hasMany(Prescription::class);
    }

    /** @return HasMany<ConsultationAddendum, $this> */
    public function addenda(): HasMany
    {
        return $this->hasMany(ConsultationAddendum::class)->orderBy('id');
    }

    /** @return HasMany<ToothRecord, $this> */
    public function toothRecords(): HasMany
    {
        return $this->hasMany(ToothRecord::class)->orderBy('id');
    }

    /** @return HasMany<TreatmentSession, $this> */
    public function sessions(): HasMany
    {
        return $this->hasMany(TreatmentSession::class)->orderBy('id');
    }

    /** @return HasOne<FollowUp, $this> */
    public function followUp(): HasOne
    {
        return $this->hasOne(FollowUp::class)->latestOfMany();
    }

    public function isDraft(): bool
    {
        return $this->status === ConsultationStatus::Draft;
    }
}
