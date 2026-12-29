@php
    $retry = session()->hasOldInput();
    $names = $catalogue->pluck('name', 'id');
    $lines = collect(old('catalogue', []))->map(fn ($line) => [...$line, 'name' => $names[$line['treatment_id'] ?? 0] ?? ''])
        ->concat(collect(old('additional', []))->map(fn ($line) => [...$line, 'name' => $line['description'] ?? '']))->values();
    $data = ['fee' => (string) old('consultation_charge', $fee), 'treatments' => $treatments->map(fn ($t) => ['id' => $t->id, 'charges' => $t->charges]), 'selected' => array_map('strval', old('treatment_ids', $retry ? [] : $treatments->whereIn('status', [\App\Enums\TreatmentStatus::InProgress, \App\Enums\TreatmentStatus::Completed])->pluck('id')->all())), 'catalogue' => $catalogue->map(fn ($t) => ['id' => $t->id, 'name' => $t->name, 'price' => $t->price]), 'lines' => $lines, 'discount' => (string) old('discount', ''), 'paid' => (string) old('amount_paid', ''), 'method' => old('method', 'cash'), 'follow' => $guided && ! $retry];
    $doctor = auth()->user()->can('clinical.manage');
    $status = $guided?->status->value;
    $onward = $guided && $doctor && in_array($status, ['waiting', 'in_consultation'], true);
@endphp
<x-layout title="New bill">
    <script type="application/json" id="invoice-data">@json($data, JSON_HEX_TAG | JSON_HEX_AMP)</script>
    <datalist id="price-list">@foreach ($catalogue as $t)<option value="{{ $t->name }}">{{ \App\Support\Money::format($t->price) }}</option>@endforeach</datalist>
    <x-page-head :eyebrow="$guided ? 'Patient visit' : 'Billing'" :title="$patient->name" :count="$patient->patient_code" :back="$guided ? null : route('patients.show', $patient)">@if ($guided)<a class="link text-sm" href="{{ route('visits.create') }}">Start over</a>@endif</x-page-head>
    @if ($guided)<x-visit-steps :current="2" :patient="$patient" :visit="$guided"/>@endif
    <div class="grid items-start gap-5 lg:grid-cols-[21.25rem_minmax(0,1fr)]">
    <x-patient-aside :patient="$patient" :visit="$guided"/>
    <div class="min-w-0 space-y-5">
    @if ($billed->isNotEmpty())
        <section class="card flex flex-wrap items-center gap-3 p-5">
            <div class="min-w-60 flex-1"><h2>Bill ready for this visit</h2>
                @foreach ($billed as $done)<p class="mt-1 text-sm"><a class="link code" href="{{ route('invoices.show', $done) }}">{{ $done->invoice_number }}</a> · @money($done->total), paid @money($done->amount_paid) <x-badge :status="$done->status"/> <a class="link ml-1" target="_blank" href="{{ route('invoices.pdf', $done) }}">Print</a></p>@endforeach</div>
            @if ($doctor && $guided->consultation)<a class="btn btn-primary" href="{{ route('consultations.show', $guided->consultation) }}">Continue to consultation</a>
            @elseif ($doctor && $status === 'waiting')<form method="post" action="{{ route('visits.start', $guided) }}">@csrf<button class="btn btn-primary">Continue to consultation</button></form>
            @else<a class="btn btn-primary" href="{{ route('home') }}">{{ $status === 'completed' ? 'Back to today' : 'Done, send to doctor' }}</a><a class="btn btn-secondary" href="{{ route('visits.create') }}">Start next patient</a>@endif
        </section>
        <details @if ($errors->any() || $treatments->isNotEmpty()) open @endif><summary class="link mb-5 text-sm">Add another bill for this visit</summary>
    @endif
    <form id="bill" method="post" action="{{ route('invoices.store', $patient) }}" x-data="invoiceForm" @library-added.window="addTreatment($event.detail)" class="card p-5">@csrf<input type="hidden" name="visit_id" value="{{ $guided?->id ?? $visit?->id }}">@if ($guided)<input type="hidden" name="guided" value="1">@endif
        <h2>Payment & billing</h2>
        <div class="-mx-5 mt-3 overflow-x-auto"><table class="table bill-lines"><thead><tr><th>Treatment / item</th><th>Qty</th><th>Rate (₹)</th><th>Amount</th><th><span class="sr-only">Remove</span></th></tr></thead><tbody>
            <tr><td><span class="font-medium text-slate-900">Consultation</span><span class="mt-1 flex flex-wrap gap-x-3">@foreach (['New' => $fees['new'], 'Follow-up' => $fees['follow_up'], 'No fee' => '0'] as $label => $amount)<button type="button" class="link text-xs" @click="fee = '{{ $amount }}'">{{ $label }}{{ (float) $amount > 0 ? ' '.\App\Support\Money::format($amount) : '' }}</button>@endforeach</span></td><td>1</td><td><input id="fee" type="number" name="consultation_charge" min="0" step="0.01" class="input w-28" x-model="fee" aria-label="Consultation charge"></td><td class="tabular-nums" x-text="rupees(paise(fee))"></td><td></td></tr>
            @foreach ($treatments as $t)<tr><td><label class="flex items-center gap-3"><input type="checkbox" name="treatment_ids[]" value="{{ $t->id }}" class="size-4.5 shrink-0 accent-brand-600" x-model="selected"><span><span class="font-medium text-slate-900">{{ $t->name }}{{ $t->teethLabel() ? ' (tooth '.$t->teethLabel().')' : '' }}</span><span class="hint block">Recorded by the doctor · {{ $t->status->label() }}</span></span></label></td><td>1</td><td class="tabular-nums">{{ \App\Support\Money::format($t->charges) }}</td><td class="tabular-nums" x-text="selected.includes('{{ $t->id }}') ? '{{ \App\Support\Money::format($t->charges) }}' : 'Not billed'"></td><td></td></tr>@endforeach
            <template x-for="(line, i) in lines" :key="i"><tr>
                <td><input class="input min-w-48" list="price-list" x-model="line.name" @input="match(line)" :name="line.treatment_id ? null : `additional[${i}][description]`" maxlength="140" placeholder="Choose a treatment or type an item" aria-label="Treatment or item" required><template x-if="line.treatment_id"><input type="hidden" :name="`catalogue[${i}][treatment_id]`" :value="line.treatment_id"></template></td>
                <td><input class="input w-18" type="number" min="1" :max="line.treatment_id ? 32 : 999" :name="`${line.treatment_id ? 'catalogue' : 'additional'}[${i}][quantity]`" x-model="line.quantity" aria-label="Quantity" required></td>
                <td><input class="input w-28" type="number" min="0" step="0.01" :name="`${line.treatment_id ? 'catalogue' : 'additional'}[${i}][amount]`" x-model="line.amount" aria-label="Rate" required></td>
                <td class="tabular-nums" x-text="rupees(lineTotal(line))"></td><td><button type="button" class="btn btn-danger btn-sm" @click="lines.splice(i, 1)" aria-label="Remove"><x-icon name="close" class="size-4"/></button></td></tr></template>
        </tbody></table></div>
        <div class="mt-3 flex flex-wrap items-center gap-3"><button type="button" class="btn btn-secondary btn-sm" @click="addItem()">Add item</button>@can('treatments.add')<button type="button" class="link text-[13px]" data-open="quick-treatments">Add new treatment</button>@endcan</div>
        <div class="mt-5 grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_14rem]">
            <div class="grid gap-3 sm:grid-cols-3">
                <div><label class="label" for="discount">Discount (₹)</label><input id="discount" name="discount" type="number" min="0" step="0.01" class="input" x-model="discount" placeholder="0"></div>
                <div><label class="label" for="paid">Amount paid now (₹)</label><input id="paid" name="amount_paid" type="number" min="0" step="0.01" class="input" x-model="paid" @input="follow = false" placeholder="0"><span class="mt-1 flex gap-3"><button type="button" class="link text-xs" @click="follow = true">Full amount</button><button type="button" class="link text-xs" @click="follow = false; paid = ''">Pay later</button></span></div>
                <div><label class="label" for="method">Payment mode</label><select id="method" name="method" class="input" x-model="method">@foreach ($methods as $m)<option value="{{ $m->value }}">{{ $m->label() }}</option>@endforeach</select></div>
                <div class="sm:col-span-3" x-show="paise(discount) > 0" x-cloak><x-field name="discount_reason" label="Reason for discount"/></div>
                <div class="sm:col-span-3" x-show="method !== 'cash'" x-cloak><x-field name="reference" label="Transaction reference"/></div>
            </div>
            <dl class="grid grid-cols-[1fr_auto] gap-y-1.5 [&_dd]:text-right [&_dd]:tabular-nums"><dt>Subtotal</dt><dd x-text="rupees(subtotal)"></dd>
                <dt class="border-t border-slate-200 pt-1.5 text-lg font-bold text-slate-900">Total</dt><dd class="border-t border-slate-200 pt-1.5 text-lg font-bold text-slate-900" x-text="rupees(total)"></dd>
                <dt class="text-slate-500">Paid</dt><dd class="text-slate-500" x-text="rupees(paise(paid))"></dd>
                <dt :class="balance ? 'text-red-700' : 'hidden'" x-text="balance < 0 ? 'More than the total' : 'Balance due'"></dt><dd :class="balance ? 'text-red-700' : 'hidden'" x-text="rupees(Math.abs(balance))"></dd></dl>
        </div>
        <div class="mt-5 flex flex-wrap justify-end gap-2">
            @if ($guided && $billed->isEmpty())
                @if ($doctor && $guided->consultation)<a class="btn btn-secondary" href="{{ route('consultations.show', $guided->consultation) }}">Skip to consultation</a>
                @elseif ($doctor && $status === 'waiting')<button form="skip-bill" class="btn" :class="subtotal ? 'btn-secondary' : 'btn-primary'" x-text="subtotal ? 'Skip to consultation' : 'Continue without a bill'">Skip to consultation</button>
                @elseif ($status !== 'completed')<a class="btn btn-secondary" href="{{ route('home') }}">Bill later, send to doctor</a>@endif
            @endif
            <button class="btn btn-primary" @if ($onward && $billed->isEmpty()) x-show="subtotal" @endif @if ($onward) name="start" value="1" @endif :disabled="!subtotal || balance < 0">{{ $onward ? 'Continue to consultation' : ($guided ? 'Save bill' : 'Generate invoice') }}</button>
        </div>
    </form>
    @if ($billed->isNotEmpty())</details>@endif
    @if ($guided && $doctor && $status === 'waiting')<form id="skip-bill" method="post" action="{{ route('visits.start', $guided) }}">@csrf</form>@endif
    </div></div>
    @can('treatments.add')<x-quick-add library="treatments"/>@endcan
</x-layout>
