<?php

namespace App\Models;

use App\Enums\InvoiceStatus;
use App\Enums\TreatmentStatus;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PatientTreatment extends Model
{
    use Auditable;

    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'description' => 'encrypted',
            'treatment_date' => 'date',
            'charges' => 'decimal:2',
            'status' => TreatmentStatus::class,
            'next_session_date' => 'date',
            'follow_up_date' => 'date',
            'completed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Patient, $this> */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    /** @return BelongsTo<Consultation, $this> */
    public function consultation(): BelongsTo
    {
        return $this->belongsTo(Consultation::class);
    }

    /** @return BelongsTo<Treatment, $this> */
    public function treatment(): BelongsTo
    {
        return $this->belongsTo(Treatment::class);
    }

    /** @return HasMany<PatientTreatmentTooth, $this> */
    public function teeth(): HasMany
    {
        return $this->hasMany(PatientTreatmentTooth::class)->orderBy('id');
    }

    /** @return HasMany<TreatmentSession, $this> */
    public function sessions(): HasMany
    {
        return $this->hasMany(TreatmentSession::class)->orderBy('id');
    }

    /** @return HasMany<InvoiceItem, $this> */
    public function invoiceItems(): HasMany
    {
        return $this->hasMany(InvoiceItem::class)->orderBy('id');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @param Builder<self> $query */
    public function scopeUnbilled(Builder $query): void
    {
        $query->whereDoesntHave('invoiceItems.invoice', fn (Builder $invoice) => $invoice->where('status', '!=', InvoiceStatus::Cancelled));
    }

    public function isBilled(): bool
    {
        return $this->invoiceItems()->whereHas('invoice', fn (Builder $invoice) => $invoice->where('status', '!=', InvoiceStatus::Cancelled))->exists();
    }

    public function teethLabel(): string
    {
        return $this->teeth->pluck('tooth_number')->sort()->implode(', ');
    }
}
