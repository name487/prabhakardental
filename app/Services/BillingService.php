<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\TreatmentStatus;
use App\Models\Consultation;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Patient;
use App\Models\PatientTreatment;
use App\Models\Payment;
use App\Models\Treatment;
use App\Models\User;
use App\Support\Money;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BillingService
{
    public function __construct(private SequenceService $sequences) {}

    /** @return Collection<int, PatientTreatment> */
    public function billable(Patient $patient): Collection
    {
        return $patient->treatments()->unbilled()->with('teeth')
            ->whereIn('status', [TreatmentStatus::Planned, TreatmentStatus::InProgress, TreatmentStatus::Completed])
            ->oldest('id')->get();
    }

    /**
     * Links a treatment to a line already billed for the same visit, so it is not charged twice.
     */
    public function claimPrepaidLine(PatientTreatment $treatment, ?Consultation $consultation): void
    {
        if (! $consultation || ! $treatment->treatment_id || in_array($treatment->status, [TreatmentStatus::Recommended, TreatmentStatus::Cancelled], true) || $treatment->isBilled()) {
            return;
        }
        $line = InvoiceItem::query()->whereNull('patient_treatment_id')->where('treatment_id', $treatment->treatment_id)
            ->whereHas('invoice', fn ($invoice) => $invoice->where('visit_id', $consultation->visit_id)->where('status', '!=', InvoiceStatus::Cancelled))
            ->oldest('id')->lockForUpdate()->first();
        if ($line) {
            $line->update(['patient_treatment_id' => $treatment->id]);
            $treatment->update(['charges' => $line->amount]);
        }
    }

    /** @param array<string, mixed> $data */
    public function createInvoice(Patient $patient, array $data, User $user): Invoice
    {
        return DB::transaction(function () use ($patient, $data, $user): Invoice {
            Patient::query()->lockForUpdate()->findOrFail($patient->id);
            $items = [];

            if (Money::toPaise($data['consultation_charge'] ?? 0) > 0) {
                $items[] = ['type' => 'consultation', 'description' => 'Consultation', 'amount' => $data['consultation_charge']];
            }

            $ids = array_unique(array_map('intval', $data['treatment_ids'] ?? []));
            $treatments = $this->billable($patient)->whereIn('id', $ids);
            if ($treatments->count() !== count($ids)) {
                throw ValidationException::withMessages(['treatment_ids' => 'A selected treatment has already been invoiced or changed. Reload and try again.']);
            }
            foreach ($treatments as $treatment) {
                $teeth = $treatment->teethLabel();
                $items[] = [
                    'type' => 'treatment',
                    'patient_treatment_id' => $treatment->id,
                    'description' => $treatment->name.($teeth ? " (tooth {$teeth})" : ''),
                    'amount' => $treatment->charges,
                ];
            }
            foreach ($data['catalogue'] ?? [] as $line) {
                // One line per treatment, so each can later be matched to the one the doctor records.
                $treatment = Treatment::query()->active()->findOrFail($line['treatment_id']);
                for ($i = 0; $i < (int) $line['quantity']; $i++) {
                    $items[] = ['type' => 'treatment', 'treatment_id' => $treatment->id, 'description' => $treatment->name, 'amount' => $line['amount']];
                }
            }
            foreach ($data['additional'] ?? [] as $line) {
                if (Money::toPaise($line['amount'] ?? 0) > 0) {
                    $quantity = (int) ($line['quantity'] ?? 1);
                    $items[] = [
                        'type' => 'additional', 'description' => $line['description'].($quantity > 1 ? " × {$quantity}" : ''),
                        'amount' => Money::fromPaise(Money::toPaise($line['amount']) * $quantity),
                    ];
                }
            }
            if ($items === []) {
                throw ValidationException::withMessages(['items' => 'Add at least one charge to the invoice.']);
            }

            $subtotal = array_sum(array_map(fn (array $item) => Money::toPaise($item['amount']), $items));
            $discount = Money::toPaise($data['discount'] ?? 0);
            if ($discount > $subtotal) {
                throw ValidationException::withMessages(['discount' => 'The discount is larger than the invoice.']);
            }

            $invoice = Invoice::create([
                'invoice_number' => $this->sequences->invoiceNumber(),
                'patient_id' => $patient->id,
                'visit_id' => $data['visit_id'] ?? null,
                'invoice_date' => today(),
                'subtotal' => Money::fromPaise($subtotal),
                'discount' => Money::fromPaise($discount),
                'discount_reason' => $data['discount_reason'] ?? null,
                'total' => Money::fromPaise($subtotal - $discount),
                'amount_paid' => 0,
                'status' => $subtotal === $discount ? InvoiceStatus::Paid : InvoiceStatus::Unpaid,
                'notes' => $data['notes'] ?? null,
                'created_by' => $user->id,
            ]);
            $invoice->items()->createMany($items);

            if (Money::toPaise($data['amount_paid'] ?? 0) > 0) {
                $this->pay($invoice, ['amount' => $data['amount_paid'], 'method' => $data['method'], 'reference' => $data['reference'] ?? null], $user);
            }

            return $invoice->refresh();
        });
    }

    /** @param array{amount: string|float, method: string, reference?: ?string, idempotency_key?: ?string} $data */
    public function pay(Invoice $invoice, array $data, User $user): Payment
    {
        return DB::transaction(function () use ($invoice, $data, $user): Payment {
            $invoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);

            // A double click or resubmitted form must not record the payment twice.
            if (! empty($data['idempotency_key'])) {
                $existing = Payment::query()->where('idempotency_key', $data['idempotency_key'])->where('invoice_id', $invoice->id)->first();
                if ($existing) {
                    return $existing;
                }
            }
            if ($invoice->status === InvoiceStatus::Cancelled) {
                throw ValidationException::withMessages(['amount' => 'This invoice is cancelled.']);
            }
            $paise = Money::toPaise($data['amount']);
            if ($paise <= 0 || $paise > Money::toPaise($invoice->balance())) {
                throw ValidationException::withMessages(['amount' => 'Enter an amount up to the balance of '.Money::format($invoice->balance()).'.']);
            }

            $payment = $invoice->payments()->create([
                'receipt_number' => $this->sequences->receiptNumber(),
                'patient_id' => $invoice->patient_id,
                'amount' => Money::fromPaise($paise),
                'method' => PaymentMethod::from($data['method']),
                'reference' => $data['reference'] ?? null,
                'idempotency_key' => $data['idempotency_key'] ?? null,
                'paid_at' => now(),
                'received_by' => $user->id,
            ]);
            $this->recalculate($invoice);

            return $payment;
        });
    }

    public function voidPayment(Payment $payment, string $reason, User $user): void
    {
        DB::transaction(function () use ($payment, $reason, $user): void {
            $invoice = Invoice::query()->lockForUpdate()->findOrFail($payment->invoice_id);
            if ($payment->refresh()->voided_at) {
                throw ValidationException::withMessages(['reason' => 'This payment is already void.']);
            }
            $payment->update(['voided_at' => now(), 'void_reason' => $reason, 'voided_by' => $user->id]);
            $this->recalculate($invoice);
        });
    }

    public function cancelInvoice(Invoice $invoice, string $reason): void
    {
        DB::transaction(function () use ($invoice, $reason): void {
            $invoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);
            if ($invoice->status === InvoiceStatus::Cancelled) {
                throw ValidationException::withMessages(['reason' => 'This invoice is already cancelled.']);
            }
            if (Money::toPaise($invoice->amount_paid) > 0) {
                throw ValidationException::withMessages(['reason' => 'Void the payments on this invoice before cancelling it.']);
            }
            $invoice->update(['status' => InvoiceStatus::Cancelled, 'cancel_reason' => $reason]);
        });
    }

    private function recalculate(Invoice $invoice): void
    {
        $paid = Money::toPaise($invoice->payments()->valid()->sum('amount'));
        $invoice->update([
            'amount_paid' => Money::fromPaise($paid),
            'status' => match (true) {
                $paid >= Money::toPaise($invoice->total) => InvoiceStatus::Paid,
                $paid > 0 => InvoiceStatus::Partial,
                default => InvoiceStatus::Unpaid,
            },
        ]);
    }
}
