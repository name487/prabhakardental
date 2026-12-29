<?php

namespace App\Models;

use App\Enums\ConsentPurpose;
use App\Enums\Gender;
use App\Enums\InvoiceStatus;
use App\Models\Concerns\Auditable;
use App\Support\Mobile;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Patient extends Model
{
    use Auditable, HasFactory;

    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'address' => 'encrypted',
            'email' => 'encrypted',
            'emergency_contact_name' => 'encrypted',
            'emergency_contact_phone' => 'encrypted',
            'guardian_name' => 'encrypted',
            'guardian_relation' => 'encrypted',
            'guardian_phone' => 'encrypted',
            'date_of_birth' => 'date',
            'dob_is_estimated' => 'boolean',
            'registered_on' => 'date',
            'gender' => Gender::class,
            'archived_at' => 'datetime',
        ];
    }

    /** @return HasMany<MedicalHistory, $this> */
    public function medicalHistories(): HasMany
    {
        return $this->hasMany(MedicalHistory::class);
    }

    /** @return HasOne<MedicalHistory, $this> */
    public function latestHistory(): HasOne
    {
        return $this->hasOne(MedicalHistory::class)->latestOfMany();
    }

    /** @return HasMany<VitalSign, $this> */
    public function vitalSigns(): HasMany
    {
        return $this->hasMany(VitalSign::class);
    }

    /** @return HasOne<VitalSign, $this> */
    public function latestVitals(): HasOne
    {
        return $this->hasOne(VitalSign::class)->latestOfMany();
    }

    /** @return HasMany<Consent, $this> */
    public function consents(): HasMany
    {
        return $this->hasMany(Consent::class);
    }

    /** @return HasMany<Appointment, $this> */
    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    /** @return HasMany<Visit, $this> */
    public function visits(): HasMany
    {
        return $this->hasMany(Visit::class);
    }

    /** @return HasMany<Consultation, $this> */
    public function consultations(): HasMany
    {
        return $this->hasMany(Consultation::class);
    }

    /** @return HasMany<PatientDiagnosis, $this> */
    public function diagnoses(): HasMany
    {
        return $this->hasMany(PatientDiagnosis::class);
    }

    /** @return HasMany<ToothRecord, $this> */
    public function toothRecords(): HasMany
    {
        return $this->hasMany(ToothRecord::class);
    }

    /** @return HasMany<PatientTreatment, $this> */
    public function treatments(): HasMany
    {
        return $this->hasMany(PatientTreatment::class);
    }

    /** @return HasMany<Prescription, $this> */
    public function prescriptions(): HasMany
    {
        return $this->hasMany(Prescription::class);
    }

    /** @return HasMany<FollowUp, $this> */
    public function followUps(): HasMany
    {
        return $this->hasMany(FollowUp::class);
    }

    /** @return HasMany<Invoice, $this> */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** @return HasMany<ContactLog, $this> */
    public function contactLogs(): HasMany
    {
        return $this->hasMany(ContactLog::class);
    }

    /** Up to two letters for the round marker beside a name. */
    /** Whether anything beyond registration details has been recorded. */
    public function hasRecords(): bool
    {
        return collect(['visits', 'appointments', 'consultations', 'treatments', 'followUps', 'invoices', 'payments', 'contactLogs'])
            ->contains(fn (string $relation) => $this->{$relation}()->exists());
    }

    public function initials(): string
    {
        return collect(explode(' ', $this->name))->filter()->take(2)->map(fn (string $part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('');
    }

    public function age(): int
    {
        return (int) $this->date_of_birth->age;
    }

    public function isMinor(): bool
    {
        return $this->age() < 18;
    }

    public function phoneLabel(): string
    {
        return $this->mobile ?: 'No mobile';
    }

    public function ageGender(): string
    {
        return $this->age().' y / '.$this->gender->label();
    }

    public function hasConsent(ConsentPurpose $purpose): bool
    {
        return (bool) $this->consents()->where('purpose', $purpose)->latest('id')->value('granted');
    }

    public function outstandingBalance(): string
    {
        $invoices = $this->invoices()->where('status', '!=', InvoiceStatus::Cancelled);

        return Money::fromPaise(Money::toPaise($invoices->sum('total')) - Money::toPaise($invoices->sum('amount_paid')));
    }

    /** @param Builder<self> $query */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);
        if ($term === '') {
            return;
        }

        $like = '%'.preg_replace('/([%_!])/', '!$1', mb_strtolower($term)).'%';
        $digits = Mobile::normalise($term);

        $query->where(function (Builder $inner) use ($like, $digits) {
            $inner->whereRaw("lower(name) like ? escape '!'", [$like])
                ->orWhereRaw("lower(patient_code) like ? escape '!'", [$like]);
            if (strlen($digits) >= 3) {
                $inner->orWhere('mobile', 'like', '%'.$digits.'%');
            }
        });
    }
}
