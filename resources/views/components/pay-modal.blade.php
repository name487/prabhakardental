@props(['invoice'])
<x-modal id="pay-{{ $invoice->id }}" title="Record payment">
    <form method="post" action="{{ route('invoices.pay', $invoice) }}" class="space-y-4">@csrf<input type="hidden" name="idempotency_key" value="{{ Str::uuid() }}">
        <p class="text-sm text-slate-600">Bill <span class="code">{{ $invoice->invoice_number }}</span> · due <strong>@money($invoice->balance())</strong></p>
        <div><label class="label" for="pay-amount-{{ $invoice->id }}">Amount received (₹) *</label><input id="pay-amount-{{ $invoice->id }}" class="input" type="number" name="amount" min="0.01" step="0.01" max="{{ $invoice->balance() }}" value="{{ $invoice->balance() }}" required></div>
        <fieldset><legend class="label">Method</legend><div class="grid grid-cols-2 gap-2">@foreach (\App\Enums\PaymentMethod::cases() as $method)<label class="tick"><input type="radio" name="method" value="{{ $method->value }}" required @checked($loop->first)>{{ $method->label() }}</label>@endforeach</div></fieldset>
        <div><label class="label" for="pay-reference-{{ $invoice->id }}">Transaction reference</label><input id="pay-reference-{{ $invoice->id }}" class="input" name="reference" maxlength="100"></div>
        <button class="btn btn-primary w-full">Save payment</button>
    </form>
</x-modal>
