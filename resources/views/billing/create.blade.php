@php
    $data = ['fee' => (string) old('consultation_charge', $fee), 'treatments' => $treatments->map(fn ($t) => ['id' => $t->id, 'charges' => $t->charges]), 'selected' => array_map('strval', old('treatment_ids', $treatments->whereIn('status', [\App\Enums\TreatmentStatus::InProgress, \App\Enums\TreatmentStatus::Completed])->pluck('id')->all())), 'extra' => array_values(old('additional', [])), 'discount' => (string) old('discount', ''), 'paid' => (string) old('amount_paid', ''), 'method' => old('method', 'cash')];
@endphp
<x-layout title="New bill">
    <script type="application/json" id="invoice-data">@json($data, JSON_HEX_TAG | JSON_HEX_AMP)</script>
    <h1 class="mb-1">New bill</h1><p class="mb-5 text-sm text-slate-600"><strong>{{ $patient->name }}</strong> · {{ $patient->patient_code }} · {{ $patient->mobile }}@if ((float) $outstanding > 0) · <span class="font-medium text-red-700">Earlier balance @money($outstanding)</span>@endif</p>
    <form method="post" action="{{ route('invoices.store', $patient) }}" x-data="invoiceForm" class="grid items-start gap-5 lg:grid-cols-[1fr_22rem]">@csrf<input type="hidden" name="visit_id" value="{{ $visit?->id }}">
        <div class="space-y-5">
            <section class="card p-5"><label class="label" for="fee">Consultation charge (₹)</label><div class="flex flex-wrap gap-2"><input id="fee" type="number" name="consultation_charge" min="0" step="0.01" class="input w-36" x-model="fee">@foreach (['New' => $fees['new'], 'Follow-up' => $fees['follow_up'], 'None' => '0'] as $label => $amount)<button type="button" class="chip" @click="fee = '{{ $amount }}'">{{ $label }}: @money($amount)</button>@endforeach</div></section>
            <section class="card"><div class="card-head"><h2>Treatments not yet billed</h2></div>
                @forelse ($treatments as $t)<label class="flex min-h-12 items-center gap-3 border-b border-slate-100 px-5 py-3 text-sm last:border-0 hover:bg-slate-50"><input type="checkbox" name="treatment_ids[]" value="{{ $t->id }}" class="size-4.5 accent-brand-600" x-model="selected"><span class="flex-1">{{ $t->name }}{{ $t->teethLabel() ? ' (tooth '.$t->teethLabel().')' : '' }}</span><x-badge :status="$t->status"/><span class="w-24 text-right font-medium tabular-nums">@money($t->charges)</span></label>
                @empty <x-empty>No treatments to bill.</x-empty> @endforelse</section>
            <section class="card"><div class="card-head"><h2>Additional charges</h2><button type="button" class="btn btn-secondary btn-sm" @click="extra.push({ description: '', amount: '' })">Add charge</button></div>
                <template x-for="(line, i) in extra" :key="i"><div class="flex gap-2 px-5 py-2.5"><input class="input" :name="`additional[${i}][description]`" x-model="line.description" placeholder="Description, e.g. X-ray" aria-label="Description" required maxlength="150"><input class="input w-32" type="number" min="0" step="0.01" :name="`additional[${i}][amount]`" x-model="line.amount" placeholder="Amount" aria-label="Amount" required><button type="button" class="btn btn-danger" @click="extra.splice(i, 1)" aria-label="Remove"><x-icon name="close" class="size-4"/></button></div></template>
                <p x-show="!extra.length" class="hint px-5 py-4">None</p></section>
        </div>
        <section class="card space-y-4 p-5 lg:sticky lg:top-20">
            <div class="flex justify-between text-sm"><span>Subtotal</span><span class="font-medium tabular-nums" x-text="rupees(subtotal)"></span></div>
            <div class="grid grid-cols-2 gap-2"><div><label class="label" for="discount">Discount (₹)</label><input id="discount" name="discount" type="number" min="0" step="0.01" class="input" x-model="discount"></div><x-field name="discount_reason" label="Reason"/></div>
            <div class="flex items-baseline justify-between border-t border-slate-200 pt-4"><span class="font-semibold">Total</span><span class="text-2xl font-semibold tabular-nums" x-text="rupees(total)"></span></div>
            <div><div class="mb-1 flex justify-between"><label class="label mb-0" for="paid">Paid now (₹)</label><button type="button" class="link text-[13px]" @click="paid = (total / 100).toFixed(2)">Full amount</button></div><input id="paid" name="amount_paid" type="number" min="0" step="0.01" class="input" x-model="paid"></div>
            <fieldset><legend class="label">Payment method</legend><div class="grid grid-cols-2 gap-2">@foreach ($methods as $m)<label class="tick"><input type="radio" name="method" value="{{ $m->value }}" x-model="method">{{ $m->label() }}</label>@endforeach</div></fieldset>
            <div x-show="method !== 'cash'"><x-field name="reference" label="Transaction reference"/></div>
            <p class="flex justify-between text-sm" :class="balance < 0 ? 'text-red-700' : 'text-slate-600'"><span x-text="balance < 0 ? 'More than the total' : 'Balance after this payment'"></span><span class="font-medium tabular-nums" x-text="rupees(balance)"></span></p>
            <button class="btn btn-primary w-full" :disabled="!subtotal || balance < 0">Generate invoice</button>
        </section>
    </form>
</x-layout>
