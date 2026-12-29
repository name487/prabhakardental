<?php

namespace App\Http\Controllers;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\VisitStatus;
use App\Enums\VisitType;
use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\Treatment;
use App\Models\Visit;
use App\Services\BillingService;
use App\Services\VisitService;
use App\Support\Money;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function __construct(private BillingService $billing) {}

    public function index(Request $request): View
    {
        $status = $request->input('status');
        $invoices = Invoice::query()->with('patient')
            ->when($status === 'outstanding', fn ($q) => $q->whereIn('status', [InvoiceStatus::Unpaid, InvoiceStatus::Partial]))
            ->when(InvoiceStatus::tryFrom((string) $status), fn ($q, $value) => $q->where('status', $value))
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($inner) => $inner
                ->where('invoice_number', 'like', '%'.$request->string('q')->trim().'%')
                ->orWhereHas('patient', fn ($patient) => $patient->search($request->string('q')))));
        $open = Invoice::query()->where('status', '!=', InvoiceStatus::Cancelled);

        return view('billing.index', [
            'invoices' => $invoices->latest('id')->paginate(25)->withQueryString(),
            'collectedToday' => Payment::query()->valid()->whereDate('paid_at', today())->sum('amount'),
            'outstanding' => Money::fromPaise(Money::toPaise((clone $open)->sum('total')) - Money::toPaise((clone $open)->sum('amount_paid'))),
            'toBill' => $request->user()->can('billing.manage') ? Visit::query()->with('patient')->whereDate('visit_date', today())
                ->where('status', VisitStatus::Completed)->whereDoesntHave('invoices', fn ($q) => $q->where('status', '!=', InvoiceStatus::Cancelled))->get() : collect(),
        ]);
    }

    public function create(Request $request, Patient $patient): View
    {
        // Step 2 of the guided visit when a visit is named; otherwise a stand-alone bill.
        $guided = $request->filled('visit') ? $patient->visits()->with(['invoices.items', 'consultation'])->findOrFail($request->integer('visit')) : null;
        $patient->load(['latestHistory.conditions', 'latestVitals']);
        $visit = $patient->visits()->whereDate('visit_date', today())->where('status', '!=', VisitStatus::Cancelled)
            ->whereDoesntHave('invoices', fn ($q) => $q->where('status', '!=', InvoiceStatus::Cancelled))->latest('id')->first();

        return view('billing.create', [
            'guided' => $guided, 'billed' => $guided?->invoices->where('status', '!=', InvoiceStatus::Cancelled) ?? collect(),
            'catalogue' => Treatment::query()->active()->orderBy('category')->orderBy('name')->get(['id', 'name', 'category', 'price']),
            'patient' => $patient, 'visit' => $visit, 'treatments' => $this->billing->billable($patient),
            'fees' => ['new' => Setting::get('new_consultation_fee'), 'follow_up' => Setting::get('follow_up_consultation_fee')],
            'fee' => ! $visit ? '0' : Setting::get($visit->type === VisitType::New ? 'new_consultation_fee' : 'follow_up_consultation_fee'),
            'methods' => PaymentMethod::cases(),
        ]);
    }

    public function store(Request $request, Patient $patient, VisitService $visits): RedirectResponse
    {
        $data = $request->validate([
            'visit_id' => ['nullable', Rule::exists('visits', 'id')->where('patient_id', $patient->id)],
            'consultation_charge' => ['nullable', 'numeric', 'between:0,9999999'],
            'treatment_ids' => ['array'], 'treatment_ids.*' => ['integer'],
            'catalogue' => ['array', 'max:20'],
            'catalogue.*.treatment_id' => ['required', Rule::exists('treatments', 'id')->where('is_active', true)],
            'catalogue.*.quantity' => ['required', 'integer', 'between:1,32'],
            'catalogue.*.amount' => ['required', 'numeric', 'between:0,9999999'],
            'additional' => ['array', 'max:20'],
            'additional.*.description' => ['nullable', 'required_with:additional.*.amount', 'string', 'max:150'],
            'additional.*.quantity' => ['nullable', 'integer', 'between:1,999'],
            'additional.*.amount' => ['nullable', 'numeric', 'between:0,9999999'],
            'discount' => ['nullable', 'numeric', 'between:0,9999999'],
            'discount_reason' => ['nullable', 'string', 'max:200'],
            'notes' => ['nullable', 'string', 'max:200'],
            'amount_paid' => ['nullable', 'numeric', 'between:0,9999999'],
            'method' => ['nullable', Rule::requiredIf((float) $request->input('amount_paid') > 0), Rule::enum(PaymentMethod::class)],
            'reference' => ['nullable', 'string', 'max:100'],
        ]);
        $invoice = $this->billing->createInvoice($patient, $data, $request->user());
        $visit = $invoice->visit;
        if ($request->boolean('start') && $visit && $request->user()->can('clinical.manage') && ($visit->consultation || $visit->status === VisitStatus::Waiting)) {
            return redirect()->route('consultations.show', $visits->startConsultation($visit))->with('status', "Invoice {$invoice->invoice_number} created.");
        }

        return redirect()->to($request->boolean('guided') && $invoice->visit_id ? route('invoices.create', [$patient, 'visit' => $invoice->visit_id]) : route('invoices.show', $invoice))
            ->with('status', "Invoice {$invoice->invoice_number} created.");
    }

    public function show(Invoice $invoice): View
    {
        return view('billing.show', [
            'invoice' => $invoice->load(['items', 'patient', 'creator', 'payments.receiver', 'payments.voider']),
            'methods' => PaymentMethod::cases(), 'idempotencyKey' => (string) Str::uuid(),
        ]);
    }

    public function pdf(Request $request, Invoice $invoice): Response
    {
        AuditLog::record('printed', 'Invoice '.$invoice->invoice_number.' printed or downloaded', $invoice, $invoice->patient_id);
        $pdf = Pdf::loadView('pdf.invoice', ['invoice' => $invoice->load(['items', 'patient', 'payments' => fn ($q) => $q->valid()])]);
        $name = str_replace('/', '-', $invoice->invoice_number).'.pdf';

        return $request->boolean('download') ? $pdf->download($name) : $pdf->stream($name);
    }

    public function pay(Request $request, Invoice $invoice): RedirectResponse
    {
        $payment = $this->billing->pay($invoice, $request->validate([
            'amount' => ['required', 'numeric', 'gt:0'],
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'reference' => ['nullable', 'string', 'max:100'],
            'idempotency_key' => ['required', 'string', 'max:64'],
        ]), $request->user());

        return back()->with('status', 'Payment of '.Money::format($payment->amount)." recorded. Receipt {$payment->receipt_number}.");
    }

    public function receipt(Request $request, Payment $payment): Response
    {
        $pdf = Pdf::loadView('pdf.receipt', ['payment' => $payment->load(['invoice', 'patient', 'receiver'])])->setPaper('a5');
        $name = str_replace('/', '-', $payment->receipt_number).'.pdf';

        return $request->boolean('download') ? $pdf->download($name) : $pdf->stream($name);
    }

    public function voidPayment(Request $request, Payment $payment): RedirectResponse
    {
        $this->billing->voidPayment($payment, $request->validate(['reason' => ['required', 'string', 'max:200']])['reason'], $request->user());

        return back()->with('status', 'Payment voided.');
    }

    public function cancel(Request $request, Invoice $invoice): RedirectResponse
    {
        $this->billing->cancelInvoice($invoice, $request->validate(['reason' => ['required', 'string', 'max:200']])['reason']);

        return back()->with('status', 'Invoice cancelled. Its treatments can be billed again.');
    }
}
