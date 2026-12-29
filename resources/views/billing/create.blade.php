@php
    $data = ['fee' => (string) old('consultation_charge', $fee), 'treatments' => $treatments->map(fn ($t) => ['id' => $t->id, 'charges' => $t->charges]), 'selected' => array_map('strval', old('treatment_ids', $treatments->whereIn('status', [\App\Enums\TreatmentStatus::InProgress, \App\Enums\TreatmentStatus::Completed])->pluck('id')->all())), 'catalogue' => $catalogue->map(fn ($t) => ['id' => $t->id, 'name' => $t->name, 'price' => $t->price]), 'lines' => array_values(old('catalogue', [])), 'extra' => array_values(old('additional', [])), 'discount' => (string) old('discount', ''), 'paid' => (string) old('amount_paid', ''), 'method' => old('method', 'cash')];
@endphp
<x-layout title="New bill" :wide="(bool) $guided">
    <script type="application/json" id="invoice-data">@json($data, JSON_HEX_TAG | JSON_HEX_AMP)</script>
    <x-page-head :eyebrow="$guided ? 'New visit' : 'Billing'" :title="$guided ? 'Payment & billing' : 'New bill'" :back="$guided ? null : route('patients.show', $patient)"/>
    @if ($guided)<x-visit-steps :current="2" :patient="$patient" :visit="$guided"/>@endif
    @unless ($guided)<p class="-mt-2 mb-5 text-sm text-slate-600"><strong>{{ $patient->name }}</strong> · {{ $patient->patient_code }} · {{ $patient->phoneLabel() }}@if ((float) $outstanding > 0) · <span class="font-medium text-red-700">Earlier balance @money($outstanding)</span>@endif</p>@endunless
    <div class="{{ $guided ? 'grid items-start gap-5 lg:grid-cols-[19rem_minmax(0,1fr)]' : '' }}">
    @if ($guided)<x-patient-aside :patient="$patient" :visit="$guided"/>@endif
    <div class="min-w-0 space-y-5">
    @if ($guided)
        <section class="card flex flex-wrap items-center gap-3 p-5">
            <div class="min-w-60 flex-1"><h2>{{ $billed->isNotEmpty() ? 'Bill ready for this visit' : ($guided->status->value === 'completed' ? 'Consultation finished' : 'Bill now, or after the consultation') }}</h2>
                @forelse ($billed as $done)<p class="mt-1 text-sm"><a class="link code" href="{{ route('invoices.show', $done) }}">{{ $done->invoice_number }}</a> · @money($done->total), paid @money($done->amount_paid) <x-badge :status="$done->status"/> <a class="link ml-1" target="_blank" href="{{ route('invoices.pdf', $done) }}">Print</a></p>
                @empty <p class="hint mt-1">{{ $guided->status->value === 'completed' ? 'Check the treatments below and take the payment.' : 'Treatments added by the doctor can be billed at the end.' }}</p>@endforelse</div>
            @if (auth()->user()->can('clinical.manage'))
                @if ($guided->consultation)<a class="btn btn-primary" href="{{ route('consultations.show', $guided->consultation) }}">Continue to consultation</a>
                @elseif ($guided->status->value === 'waiting')<form method="post" action="{{ route('visits.start', $guided) }}">@csrf<button class="btn {{ $billed->isNotEmpty() ? 'btn-primary' : 'btn-secondary' }}">{{ $billed->isNotEmpty() ? 'Continue to consultation' : 'Skip to consultation' }}</button></form>@endif
            @elseif ($guided->status->value === 'completed')
                <a class="btn btn-secondary" href="{{ route('home') }}">Back to today</a>
            @else
                <a class="btn {{ $billed->isNotEmpty() ? 'btn-primary' : 'btn-secondary' }}" href="{{ route('home') }}">{{ $billed->isNotEmpty() ? 'Done, send to doctor' : 'Bill later, send to doctor' }}</a><a class="btn btn-secondary" href="{{ route('visits.create') }}">Start next patient</a>
            @endif
        </section>
    @endif
    @if ($billed->isNotEmpty())<details @if ($errors->any() || $treatments->isNotEmpty()) open @endif><summary class="link mb-5 text-sm">Add another bill for this visit</summary>@endif
    <form method="post" action="{{ route('invoices.store', $patient) }}" x-data="invoiceForm" @library-added.window="catalogue.push($event.detail.entry)" class="grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_21rem]">@csrf<input type="hidden" name="visit_id" value="{{ $guided?->id ?? $visit?->id }}">@if ($guided)<input type="hidden" name="guided" value="1">@endif
        <div class="space-y-5">
            <section class="card p-5"><label class="label" for="fee">Consultation charge (₹)</label><div class="flex flex-wrap gap-2"><input id="fee" type="number" name="consultation_charge" min="0" step="0.01" class="input w-36" x-model="fee">@foreach (['New' => $fees['new'], 'Follow-up' => $fees['follow_up'], 'None' => '0'] as $label => $amount)<button type="button" class="chip" @click="fee = '{{ $amount }}'">{{ $label }}: @money($amount)</button>@endforeach</div></section>
            <section class="card"><div class="card-head"><div><h2>Treatments from the price list</h2><p class="hint">For work agreed in advance. It is matched to what the doctor records, so nothing is charged twice</p></div></div>
                <div class="overflow-x-auto" x-show="lines.length" x-cloak><table class="table"><thead><tr><th>Treatment</th><th>Qty</th><th>Rate (₹)</th><th class="text-right">Amount</th><th></th></tr></thead><tbody>
                    <template x-for="(line, i) in lines" :key="i"><tr><td><input type="hidden" :name="`catalogue[${i}][treatment_id]`" :value="line.treatment_id"><span class="font-medium" x-text="treatmentName(line.treatment_id)"></span></td><td><input class="input input-sm w-18" type="number" min="1" max="32" :name="`catalogue[${i}][quantity]`" x-model="line.quantity" aria-label="Quantity" required></td><td><input class="input input-sm w-28" type="number" min="0" step="0.01" :name="`catalogue[${i}][amount]`" x-model="line.amount" aria-label="Rate" required></td><td class="text-right font-medium tabular-nums" x-text="rupees(lineTotal(line))"></td><td class="text-right"><button type="button" class="btn btn-danger btn-sm" @click="lines.splice(i, 1)" aria-label="Remove"><x-icon name="close" class="size-4"/></button></td></tr></template></tbody></table></div>
                <div class="p-5"><select class="input max-w-md" data-treatments aria-label="Add a treatment" @change="addLine($event)"><option value="">Add a treatment…</option>@foreach ($catalogue->groupBy(fn ($t) => $t->category ?: 'Other') as $category => $list)<optgroup label="{{ $category }}">@foreach ($list as $t)<option value="{{ $t->id }}">{{ $t->name }} · {{ \App\Support\Money::format($t->price) }}</option>@endforeach</optgroup>@endforeach</select>@can('treatments.add')<button type="button" class="link mt-2 text-[13px]" data-open="quick-treatments">Add new treatment</button>@endcan</div></section>
            <section class="card"><div class="card-head"><h2>Recorded by the doctor, not yet billed</h2></div>
                @forelse ($treatments as $t)<label class="flex min-h-12 items-center gap-3 border-b border-slate-100 px-5 py-3 text-sm last:border-0 hover:bg-slate-50"><input type="checkbox" name="treatment_ids[]" value="{{ $t->id }}" class="size-4.5 accent-brand-600" x-model="selected"><span class="flex-1">{{ $t->name }}{{ $t->teethLabel() ? ' (tooth '.$t->teethLabel().')' : '' }}</span><x-badge :status="$t->status"/><span class="w-24 text-right font-medium tabular-nums">@money($t->charges)</span></label>
                @empty <x-empty>No treatments to bill.</x-empty> @endforelse</section>
            <section class="card"><div class="card-head"><h2>Additional charges</h2><button type="button" class="btn btn-secondary btn-sm" @click="extra.push({ description: '', quantity: 1, amount: '' })">Add charge</button></div>
                <template x-for="(line, i) in extra" :key="i"><div class="flex gap-2 px-5 py-2.5"><input class="input" :name="`additional[${i}][description]`" x-model="line.description" placeholder="Description, e.g. X-ray" aria-label="Description" required maxlength="140"><input class="input w-20" type="number" min="1" max="999" :name="`additional[${i}][quantity]`" x-model="line.quantity" aria-label="Quantity" required><input class="input w-32" type="number" min="0" step="0.01" :name="`additional[${i}][amount]`" x-model="line.amount" placeholder="Rate" aria-label="Rate" required><button type="button" class="btn btn-danger" @click="extra.splice(i, 1)" aria-label="Remove"><x-icon name="close" class="size-4"/></button></div></template>
                <p x-show="!extra.length" class="hint px-5 py-4">None</p></section>
        </div>
        <section class="card space-y-4 p-5 xl:sticky xl:top-20">
            <div class="flex justify-between text-sm"><span>Subtotal</span><span class="font-medium tabular-nums" x-text="rupees(subtotal)"></span></div>
            <div class="grid grid-cols-2 gap-2"><div><label class="label" for="discount">Discount (₹)</label><input id="discount" name="discount" type="number" min="0" step="0.01" class="input" x-model="discount"></div><x-field name="discount_reason" label="Reason"/></div>
            <div class="flex items-baseline justify-between border-t border-slate-200 pt-4"><span class="font-semibold">Total</span><span class="text-2xl font-semibold tabular-nums" x-text="rupees(total)"></span></div>
            <div><div class="mb-1 flex justify-between"><label class="label mb-0" for="paid">Paid now (₹)</label><span class="flex gap-3"><button type="button" class="link text-[13px]" @click="paid = (total / 100).toFixed(2)">Full amount</button><button type="button" class="link text-[13px]" @click="paid = ''">Pay later</button></span></div><input id="paid" name="amount_paid" type="number" min="0" step="0.01" class="input" x-model="paid"></div>
            <fieldset><legend class="label">Payment method</legend><div class="grid grid-cols-2 gap-2">@foreach ($methods as $m)<label class="tick"><input type="radio" name="method" value="{{ $m->value }}" x-model="method">{{ $m->label() }}</label>@endforeach</div></fieldset>
            <div x-show="method !== 'cash'"><x-field name="reference" label="Transaction reference"/></div>
            <p class="flex justify-between text-sm" :class="balance < 0 ? 'text-red-700' : 'text-slate-600'"><span x-text="balance < 0 ? 'More than the total' : 'Balance after this payment'"></span><span class="font-medium tabular-nums" x-text="rupees(balance)"></span></p>
            <button class="btn btn-primary w-full" :disabled="!subtotal || balance < 0">Generate invoice</button>
        </section>
    </form>
    @if ($billed->isNotEmpty())</details>@endif
    </div></div>
    @can('treatments.add')<x-quick-add library="treatments"/>@endcan
</x-layout>
