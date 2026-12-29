<?php

namespace App\Services;

use App\Enums\FollowUpStatus;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\TreatmentStatus;
use App\Enums\VisitStatus;
use App\Enums\VisitType;
use App\Models\FollowUp;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\PatientTreatment;
use App\Models\Payment;
use App\Models\Visit;
use App\Support\Money;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Every report is a plain table (columns, rows, totals) shared by the screen, Excel and PDF versions.
 */
class ReportService
{
    public const REPORTS = [
        'daily-patients' => ['Daily Patient Report', 'Every visit in the period'],
        'monthly-patients' => ['Monthly Patient Report', 'Visits grouped by month'],
        'new-patients' => ['New Patient Report', 'Patients registered in the period'],
        'follow-ups' => ['Follow-up Report', 'Follow-ups due in the period'],
        'treatment-wise' => ['Treatment-wise Report', 'Treatments added in the period, by type'],
        'daily-revenue' => ['Daily Revenue', 'Payments received per day'],
        'monthly-revenue' => ['Monthly Revenue', 'Payments received per month'],
        'pending-payments' => ['Pending Payments', 'All invoices with a balance'],
        'completed-treatments' => ['Completed Treatments', 'Treatments completed in the period'],
        'pending-treatments' => ['Pending Treatments', 'All treatments still open'],
    ];

    /** Reports that show the present position, so the date range does not apply. */
    public const UNDATED = ['pending-payments', 'pending-treatments'];

    /** @return array{title: string, columns: list<string>, rows: list<list<string|int|float>>, totals: ?list<string|int|float>, money: list<int>} */
    public function build(string $key, Carbon $from, Carbon $to): array
    {
        $range = [$from->copy()->startOfDay(), $to->copy()->endOfDay()];
        $dates = [$from->toDateString(), $to->toDateString()];

        $report = match ($key) {
            'daily-patients' => $this->dailyPatients($dates),
            'monthly-patients' => $this->monthlyPatients($dates),
            'new-patients' => $this->table(['Registered', 'Patient ID', 'Name', 'Age / Gender', 'Mobile'],
                Patient::query()->whereDate('registered_on', '>=', $dates[0])->whereDate('registered_on', '<=', $dates[1])->oldest('registered_on')->get()
                    ->map(fn (Patient $p) => [$p->registered_on->format('d-m-Y'), $p->patient_code, $p->name, $p->ageGender(), $p->mobile])),
            'follow-ups' => $this->table(['Due', 'Patient ID', 'Name', 'Mobile', 'Reason', 'Status'],
                FollowUp::query()->with('patient')->whereDate('due_date', '>=', $dates[0])->whereDate('due_date', '<=', $dates[1])->oldest('due_date')->get()
                    ->map(fn (FollowUp $f) => [$f->due_date->format('d-m-Y'), $f->patient->patient_code, $f->patient->name, $f->patient->mobile, (string) $f->reason,
                        $f->due_date->isPast() && ! $f->due_date->isToday() && in_array($f->status, FollowUpStatus::open(), true) ? 'Overdue' : $f->status->label()])),
            'treatment-wise' => $this->treatmentWise($range),
            'daily-revenue' => $this->revenue($range, 'd-m-Y', 'Date'),
            'monthly-revenue' => $this->revenue($range, 'M Y', 'Month'),
            'pending-payments' => $this->pendingPayments(),
            'completed-treatments' => $this->treatments(PatientTreatment::query()->where('status', TreatmentStatus::Completed)->whereBetween('completed_at', $range)->oldest('completed_at'), 'Completed', 'completed_at'),
            'pending-treatments' => $this->treatments(PatientTreatment::query()->whereIn('status', TreatmentStatus::open())->orderByRaw('next_session_date is null')->orderBy('next_session_date'), 'Next session', 'next_session_date'),
        };

        return ['title' => self::REPORTS[$key][0], ...$report];
    }

    /** @return array<string, mixed> Figures for the analytics page. */
    public function analytics(Carbon $from, Carbon $to): array
    {
        $range = [$from->copy()->startOfDay(), $to->copy()->endOfDay()];
        $payments = Payment::query()->valid()->whereBetween('paid_at', $range)->get(['amount', 'method', 'paid_at']);
        $visits = Visit::query()->where('status', '!=', VisitStatus::Cancelled)->whereDate('visit_date', '>=', $from)->whereDate('visit_date', '<=', $to)->get(['visit_date', 'type', 'checked_in_at', 'started_at']);
        $monthly = $from->diffInDays($to) > 62;
        $format = $monthly ? 'Y-m' : 'Y-m-d';

        $buckets = [];
        for ($day = $from->copy()->startOfDay(); $day <= $to; $monthly ? $day->startOfMonth()->addMonth() : $day->addDay()) {
            $buckets[$day->format($format)] = $day->format($monthly ? 'M Y' : 'd M');
        }
        $series = fn (Collection $rows, string $column, callable $value) => collect($buckets)->map(fn (string $label, string $key) => [
            'label' => $label, 'value' => $value($rows->filter(fn ($row) => $row->{$column}->format($format) === $key)),
        ])->values()->all();
        $revenue = fn (Collection $rows) => $rows->sum(fn (Payment $p) => Money::toPaise($p->amount)) / 100;

        $waits = $visits->filter(fn (Visit $v) => $v->started_at !== null)->map(fn (Visit $v) => $v->checked_in_at->diffInMinutes($v->started_at));

        return [
            'revenue' => $revenue($payments),
            'visits' => $visits->count(),
            'new' => $visits->where('type', VisitType::New)->count(),
            'follow_up' => $visits->where('type', VisitType::FollowUp)->count(),
            'average_wait' => $waits->isEmpty() ? null : (int) round($waits->avg()),
            'outstanding' => (Money::toPaise(Invoice::query()->where('status', '!=', InvoiceStatus::Cancelled)->sum('total')) - Money::toPaise(Invoice::query()->where('status', '!=', InvoiceStatus::Cancelled)->sum('amount_paid'))) / 100,
            'revenue_series' => $series($payments, 'paid_at', $revenue),
            'visit_series' => $series($visits, 'visit_date', fn (Collection $rows) => $rows->count()),
            'methods' => $payments->groupBy(fn (Payment $p) => $p->method->label())->map(fn (Collection $rows, string $label) => ['label' => $label, 'value' => $revenue($rows)])->sortByDesc('value')->values()->all(),
            'treatments' => PatientTreatment::query()->where('status', TreatmentStatus::Completed)->whereBetween('completed_at', $range)->get(['name'])
                ->countBy('name')->sortDesc()->take(8)->map(fn (int $count, string $name) => ['label' => $name, 'value' => $count])->values()->all(),
        ];
    }

    /** @param array{string, string} $dates */
    private function dailyPatients(array $dates): array
    {
        return $this->table(['Date', 'Token', 'Patient ID', 'Name', 'Age / Gender', 'Mobile', 'Type', 'Status'],
            Visit::query()->with('patient')->whereDate('visit_date', '>=', $dates[0])->whereDate('visit_date', '<=', $dates[1])->oldest('visit_date')->oldest('token_number')->get()
                ->map(fn (Visit $v) => [$v->visit_date->format('d-m-Y'), $v->token_number, $v->patient->patient_code, $v->patient->name, $v->patient->ageGender(), $v->patient->mobile, $v->type->label(), $v->status->label()]));
    }

    /** @param array{string, string} $dates */
    private function monthlyPatients(array $dates): array
    {
        $visits = Visit::query()->where('status', '!=', VisitStatus::Cancelled)->whereDate('visit_date', '>=', $dates[0])->whereDate('visit_date', '<=', $dates[1])->oldest('visit_date')->get();
        $row = fn (Collection $v) => [$v->count(), $v->pluck('patient_id')->unique()->count(), $v->where('type', VisitType::New)->count(), $v->where('type', VisitType::FollowUp)->count(), $v->where('status', VisitStatus::Completed)->count()];

        return $this->table(['Month', 'Visits', 'Unique patients', 'New', 'Follow-up', 'Consultations completed'],
            $visits->groupBy(fn (Visit $v) => $v->visit_date->format('M Y'))->map(fn (Collection $v, string $month) => [$month, ...$row($v)]), ['Total', ...$row($visits)]);
    }

    /** @param array{Carbon, Carbon} $range */
    private function treatmentWise(array $range): array
    {
        $all = PatientTreatment::query()->whereBetween('created_at', $range)->orderBy('name')->get();
        $row = fn (Collection $t) => [
            $t->count(), $t->whereIn('status', TreatmentStatus::open())->count(), $t->where('status', TreatmentStatus::Completed)->count(), $t->where('status', TreatmentStatus::Cancelled)->count(),
            $t->where('status', '!=', TreatmentStatus::Cancelled)->sum(fn (PatientTreatment $x) => Money::toPaise($x->charges)) / 100,
        ];

        return $this->table(['Treatment', 'Total', 'Open', 'Completed', 'Cancelled', 'Value (₹)'],
            $all->groupBy('name')->map(fn (Collection $t, string $name) => [$name, ...$row($t)]), ['Total', ...$row($all)], [5]);
    }

    /** @param array{Carbon, Carbon} $range */
    private function revenue(array $range, string $format, string $label): array
    {
        $payments = Payment::query()->valid()->whereBetween('paid_at', $range)->oldest('paid_at')->get();
        $sum = fn (Collection $rows) => $rows->sum(fn (Payment $p) => Money::toPaise($p->amount)) / 100;
        $row = fn (Collection $rows) => [$rows->count(), ...array_map(fn ($method) => $sum($rows->where('method', $method)), PaymentMethod::cases()), $sum($rows)];

        return $this->table([$label, 'Payments', ...array_map(fn ($m) => $m->label().' (₹)', PaymentMethod::cases()), 'Total (₹)'],
            $payments->groupBy(fn (Payment $p) => $p->paid_at->format($format))->map(fn (Collection $rows, string $key) => [$key, ...$row($rows)]), ['Total', ...$row($payments)], [2, 3, 4, 5, 6]);
    }

    private function pendingPayments(): array
    {
        $rows = Invoice::query()->with('patient')->whereIn('status', [InvoiceStatus::Unpaid, InvoiceStatus::Partial])->oldest('invoice_date')->get();
        $sum = fn (callable $value) => $rows->sum(fn (Invoice $i) => Money::toPaise($value($i))) / 100;

        return $this->table(['Date', 'Invoice', 'Patient ID', 'Name', 'Mobile', 'Total (₹)', 'Paid (₹)', 'Balance (₹)', 'Days'],
            $rows->map(fn (Invoice $i) => [$i->invoice_date->format('d-m-Y'), $i->invoice_number, $i->patient->patient_code, $i->patient->name, $i->patient->mobile, (float) $i->total, (float) $i->amount_paid, (float) $i->balance(), (int) $i->invoice_date->diffInDays(today())]),
            ['Total', '', '', '', '', $sum(fn ($i) => $i->total), $sum(fn ($i) => $i->amount_paid), $sum(fn ($i) => $i->balance()), ''], [5, 6, 7]);
    }

    private function treatments(mixed $query, string $dateLabel, string $dateColumn): array
    {
        $rows = $query->with(['patient', 'teeth'])->get();

        return $this->table([$dateLabel, 'Patient ID', 'Name', 'Mobile', 'Treatment', 'Tooth', 'Status', 'Charges (₹)'],
            $rows->map(fn (PatientTreatment $t) => [$t->{$dateColumn}?->format('d-m-Y') ?? '', $t->patient->patient_code, $t->patient->name, $t->patient->mobile, $t->name, $t->teethLabel(), $t->status->label(), (float) $t->charges]),
            ['Total', '', '', '', '', '', '', $rows->sum(fn (PatientTreatment $t) => Money::toPaise($t->charges)) / 100], [7]);
    }

    private function table(array $columns, Collection $rows, ?array $totals = null, array $money = []): array
    {
        return ['columns' => $columns, 'rows' => $rows->values()->all(), 'totals' => $totals, 'money' => $money];
    }
}
