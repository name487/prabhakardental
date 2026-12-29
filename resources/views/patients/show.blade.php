@php($user = auth()->user())
<x-layout :title="$patient->name">
<div x-data="{ tab: location.hash.slice(1) || 'overview' }" x-init="$watch('tab', t => history.replaceState(null, '', '#' + t))">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <a href="{{ route('patients.index') }}" class="round" aria-label="All patients"><span aria-hidden="true">←</span></a>
                <span class="avatar avatar-lg" aria-hidden="true">{{ $patient->initials() }}</span>
                <div><h1>{{ $patient->name }}</h1>
                <p class="mt-0.5 text-sm text-slate-600"><span class="code">{{ $patient->patient_code }}</span> · {{ $patient->ageGender() }} · <x-phone :patient="$patient"/>@if ($patient->address) · {{ Str::limit($patient->address, 60) }}@endif</p></div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @canany(['appointments.manage', 'billing.manage'])<details class="relative"><summary class="btn btn-secondary list-none">More</summary><div class="absolute right-0 z-30 mt-1 w-52 rounded-xl border border-slate-200 bg-white p-1.5 shadow-xl max-sm:left-0">
                    @if ($user->can('appointments.manage') && ! $patient->archived_at && (! $todayVisit || $todayVisit->status->value === 'completed'))<button type="button" class="menu-item" data-open="check-in">Check in only</button>@endif
                    @can('billing.manage')<a href="{{ route('invoices.create', $patient) }}" class="menu-item">Create bill</a>@endcan
                    @can('followups.manage')<button type="button" class="menu-item" data-open="follow-up">Add follow-up</button>@endcan
                    <a href="{{ route('patients.timeline', $patient) }}" class="menu-item">Full history</a></div></details>@endcanany
                @can('patients.manage')<a href="{{ route('patients.edit', $patient) }}" class="btn btn-secondary">Edit details</a>@endcan
                @if ($user->can('appointments.manage') && ! $patient->archived_at)
                    <button type="button" class="btn btn-secondary border-brand-600! text-brand-700!" data-open="book" @click="$dispatch('book-open')">Book appointment</button>
                    @if ($todayVisit && $todayVisit->status->value !== 'completed')
                        <span class="btn border border-slate-200 bg-slate-50">Token {{ $todayVisit->token_number }} · {{ $todayVisit->status->label() }}</span>
                        @can('clinical.manage')<form method="post" action="{{ route('visits.start', $todayVisit) }}">@csrf<button class="btn btn-primary">Open consultation</button></form>@endcan
                    @else
                        <a href="{{ route('visits.create', ['patient' => $patient->id]) }}" class="btn btn-primary">Start visit</a>
                    @endif
                @endif
            </div>
    </div>
    @if ($patient->archived_at)<p class="mb-5"><x-badge tone="gray">Archived</x-badge></p>@endif
    @if ((float) $outstanding > 0)<div class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-amber-300 bg-amber-50 px-5 py-3 text-sm text-amber-900"><span><strong>@money($outstanding)</strong> balance due</span><button type="button" class="btn btn-secondary btn-sm" @click="tab = 'billing'">See bills</button></div>@endif
        <div class="mb-5 flex overflow-x-auto border-b border-slate-200" role="tablist">
            @foreach (array_filter(['overview' => 'Overview', 'vitals' => 'Vitals & medical history', 'clinical' => $clinical ? 'Consultations & treatment' : null, 'billing' => 'Bills', 'consent' => 'Consent & privacy']) as $key => $label)
                <button type="button" role="tab" class="tab" :class="tab === '{{ $key }}' && 'tab-on'" :aria-selected="tab === '{{ $key }}'" @click="tab = '{{ $key }}'">{{ $label }}</button>
            @endforeach
        </div>

    @php($history = $patient->latestHistory)
    <div x-show="tab === 'overview'" class="grid items-start gap-5 lg:grid-cols-[21rem_minmax(0,1fr)]">
      <section class="card p-5 [&_h3]:font-display [&_h3]:font-bold [&_h3]:text-slate-900">
        <div class="flex items-center justify-between gap-3"><h2>Medical profile</h2><button type="button" class="link text-sm" @click="tab = 'vitals'">Update</button></div>
        <div class="mt-3 flex flex-wrap gap-1.5"><x-patient-alerts :history="$history"/></div>
        <dl class="facts mt-4">
            @foreach ([
                'Vitals' => $patient->latestVitals?->summary() ?: '–', 'Conditions' => $history?->conditionNames()->implode(', ') ?: '–',
                'Sensitivity' => trim(implode(', ', $history?->sensitivityNames() ?? []).($history?->sensitivity_notes ? "\n{$history->sensitivity_notes}" : '')) ?: '–',
                'Allergies' => trim(($history?->allergyNames()->implode(', ') ?: ($history?->deniesAllergies() ? 'None known' : 'Not recorded')).($history?->allergy_notes ? "\n{$history->allergy_notes}" : '')),
                'Taking' => $history?->current_medicines, 'Registered' => $patient->registered_on->format('d M Y'), 'Birth date' => $patient->dob_is_estimated ? null : $patient->date_of_birth->format('d M Y'),
                'Blood group' => $patient->blood_group, 'Address' => $patient->address, 'Email' => $patient->email, 'Emergency' => trim($patient->emergency_contact_name.' '.$patient->emergency_contact_phone),
                'Guardian' => trim($patient->guardian_name.($patient->guardian_relation ? " ({$patient->guardian_relation})" : '').' '.$patient->guardian_phone),
            ] as $label => $value)
                @if ($value)<dt>{{ $label }}</dt><dd class="whitespace-pre-line">{{ $value }}</dd>@endif
            @endforeach
        </dl>
        <div class="mt-5 border-t border-slate-200 pt-4"><h3>Appointments</h3>
            @forelse ($appointments as $a)
                <div class="mt-3 flex items-start justify-between gap-3 text-sm"><div><p class="font-medium">{{ $a->starts_at->format('d M Y, h:i A') }}</p><p class="hint">{{ $a->treatment?->name ?? $a->type->label() }}</p></div>
                    <div class="flex items-center gap-2"><x-badge :status="$a->status"/>@can('appointments.manage')<a class="link" href="{{ route('appointments.show', $a) }}">Open</a>@endcan</div></div>
            @empty <p class="mt-2 text-sm text-slate-500">No appointments.</p> @endforelse</div>
        @if ($followUps->isNotEmpty())<div class="mt-5 border-t border-slate-200 pt-4"><h3>Follow-ups</h3>
            @foreach ($followUps as $f)<div class="mt-3 flex items-start justify-between gap-3 text-sm"><div><p class="font-medium">{{ $f->due_date->format('d M Y') }}</p><p class="hint">{{ $f->reason }}</p></div><x-badge :status="$f->status"/></div>@endforeach</div>@endif
        @can('patients.delete')<div class="mt-5 border-t border-slate-200 pt-4"><h3>Danger zone</h3><button type="button" class="btn mt-3 w-full bg-[#c5281e] text-[#fff] hover:bg-[#a82118]" data-open="delete-patient">Delete this patient</button></div>@endcan
      </section>
      <div class="space-y-5">
        <section class="card"><div class="card-head"><h2>Visit & treatment history</h2><x-badge tone="gray">{{ $visits->count() }} {{ Str::plural('visit', $visits->count()) }}</x-badge></div>
            @forelse ($visits as $v)
                @php($c = $consultations->firstWhere('visit_id', $v->id))
                @php($bills = $v->invoices->where('status', '!=', \App\Enums\InvoiceStatus::Cancelled))
                @php($approved = $c?->prescriptions->where('status', \App\Enums\PrescriptionStatus::Approved) ?? collect())
                <details class="border-b border-slate-200 last:border-0" @if ($loop->index < 3) open @endif>
                    <summary class="flex flex-wrap items-center gap-x-3 gap-y-1 px-5 py-3.5 text-sm hover:bg-slate-50"><span class="code font-semibold">{{ $v->visit_date->format('d M Y') }}</span><span class="flex-1 font-semibold text-slate-900">{{ $c?->diagnoses->pluck('name')->unique()->implode(', ') ?: ($v->complaint ?: $v->type->label()) }}</span><x-badge :status="$v->status"/>@foreach ($bills as $i)<x-badge tone="gray">{{ $i->invoice_number }}</x-badge>@endforeach</summary>
                    <div class="px-5 pb-5 text-sm">
                        <dl class="facts gap-y-2! sm:grid-cols-[7.5rem_1fr]!">
                            <dt>Time</dt><dd>{{ $v->created_at->format('h:i A') }} · {{ $v->type->label() }}</dd>
                            @if ($complaint = $c?->complaint ?: $v->complaint)<dt>Complaint</dt><dd class="whitespace-pre-line">{{ $complaint }}</dd>@endif
                            @if ($c)
                                @if ($c->findings)<dt>Findings</dt><dd class="whitespace-pre-line">{{ $c->findings }}</dd>@endif
                                <dt>Diagnosis</dt><dd>{{ $c->diagnoses->map(fn ($d) => $d->name.($d->tooth_number ? " ({$d->tooth_number})" : ''))->implode(', ') ?: '–' }}</dd>
                                <dt>Treatment</dt><dd>@forelse ($c->treatments as $t)<span class="block">{{ $t->name }}{{ $t->teethLabel() ? ' (tooth '.$t->teethLabel().')' : '' }} <x-badge :status="$t->status"/></span>@empty – @endforelse</dd>
                                @if ($c->treatment_plan)<dt>Plan</dt><dd class="whitespace-pre-line">{{ $c->treatment_plan }}</dd>@endif
                                <dt>Prescription</dt><dd>@forelse ($approved->flatMap->items as $item)<span class="block">{{ trim("{$item->name} {$item->strength}") }}: {{ implode(', ', array_filter([$item->dosage, $item->frequency, $item->duration])) }}</span>@empty – @endforelse</dd>
                                @foreach ($approved as $p)@if ($p->clinical_advice || $p->special_instructions)<dt>Instructions</dt><dd class="whitespace-pre-line">{{ trim($p->clinical_advice."\n".$p->special_instructions) }}</dd>@endif @endforeach
                            @endif
                            <dt>Vitals</dt><dd>{{ $v->vitals?->summary() ?: '–' }}</dd>
                            @foreach ($bills as $i)
                                <dt>Items</dt><dd>{{ $i->items->map(fn ($item) => $item->description.' ('.\App\Support\Money::format($item->amount).')')->implode(', ') }}</dd>
                                <dt>Bill</dt><dd><a class="link" href="{{ route('invoices.show', $i) }}">@money($i->total)</a> · paid @money($i->amount_paid){{ ($modes = $i->payments->whereNull('voided_at')->map(fn ($payment) => $payment->method->label())->unique()->implode(', ')) ? " ({$modes})" : '' }} @if ((float) $i->balance() > 0)<x-badge tone="amber">Due @money($i->balance())</x-badge>@endif</dd>
                            @endforeach
                            @if ($c?->followUp)<dt>Follow-up</dt><dd>{{ $c->followUp->appointment ? 'Booked for '.$c->followUp->appointment->starts_at->format('d M Y, h:i A') : 'Due '.$c->followUp->due_date->format('d M Y') }}</dd>@endif
                        </dl>
                        <div class="mt-3 flex flex-wrap gap-2">
                            @foreach ($approved as $p)<a class="btn btn-secondary btn-sm" target="_blank" href="{{ route('prescriptions.pdf', $p) }}">Preview Rx</a><a class="btn btn-secondary btn-sm" href="{{ route('prescriptions.pdf', [$p, 'download' => 1]) }}">Download Rx</a>@endforeach
                            @foreach ($bills as $i)<a class="btn btn-secondary btn-sm" target="_blank" href="{{ route('invoices.pdf', $i) }}">Open bill PDF</a>@if ((float) $i->balance() > 0)@can('billing.manage')<button type="button" class="btn btn-primary btn-sm" data-open="pay-{{ $i->id }}">Record payment</button>@endcan @endif @endforeach
                            @if ($c && $user->can('clinical.manage'))<a class="btn btn-secondary btn-sm" href="{{ route('consultations.show', $c) }}">{{ $c->isDraft() ? 'Resume visit' : 'Open consultation' }}</a>@endif
                        </div>
                    </div>
                </details>
            @empty <x-empty>No visits yet.</x-empty> @endforelse</section>
        @if (! $clinical && $user->can('prescriptions.print'))
            <section class="card"><div class="card-head"><h2>Prescriptions</h2></div>
                @forelse ($prescriptions as $p)
                    <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-3 text-sm last:border-0"><div><p class="font-medium">{{ $p->prescription_number }} @if ($p->status->value === 'superseded')<x-badge :status="$p->status"/>@endif</p><p class="hint">{{ $p->approved_at->format('d M Y') }}</p></div>
                        <div class="flex gap-2"><a class="btn btn-secondary btn-sm" target="_blank" href="{{ route('prescriptions.pdf', $p) }}">Preview Rx</a><a class="btn btn-secondary btn-sm" href="{{ route('prescriptions.pdf', [$p, 'download' => 1]) }}">Download Rx</a></div></div>
                @empty <x-empty>No prescriptions.</x-empty> @endforelse
            </section>
        @endif
      </div>
    </div>

    <div x-show="tab === 'vitals'" x-cloak class="space-y-5">
        @can('vitals.manage')
            <section class="card"><div class="card-head"><h2>Record vital signs</h2></div>
                <form method="post" action="{{ route('patients.vitals', $patient) }}" class="space-y-4 p-5">@csrf
                    <x-vital-fields/>
                    <button class="btn btn-primary">Save vitals</button>
                </form></section>
        @endcan
        <section class="card"><div class="card-head"><h2>Vital signs</h2></div>
            @if ($vitals->isEmpty()) <x-empty>No readings yet.</x-empty> @else
            <div class="overflow-x-auto"><table class="table"><thead><tr><th>Recorded</th><th>BP</th><th>Pulse</th><th>Temp °F</th><th>SpO₂</th><th>Sugar</th><th>Weight</th><th>Height</th><th>By</th></tr></thead>
                <tbody>@foreach ($vitals as $v)<tr class="tabular-nums"><td>{{ $v->created_at->format('d M Y, h:i A') }}</td><td>{{ $v->bloodPressure() ?? '–' }}</td><td>{{ $v->pulse ?? '–' }}</td><td>{{ $v->temperature ?? '–' }}</td><td>{{ $v->oxygen_saturation ? $v->oxygen_saturation.'%' : '–' }}</td><td>{{ $v->blood_sugar ? $v->blood_sugar.' mg/dL' : '–' }}</td><td>{{ $v->weight ? $v->weight.' kg' : '–' }}</td><td>{{ $v->height ? $v->height.' cm' : '–' }}</td><td>{{ $v->recorder->name }}</td></tr>@endforeach</tbody></table></div>@endif
        </section>
        @can('vitals.manage')
            <section class="card"><div class="card-head"><h2>Medical history</h2><p class="hint">Saving keeps every earlier version</p></div>
                <form method="post" action="{{ route('patients.history', $patient) }}" class="p-5">@csrf
                    <x-history-fields :conditions="$conditions" :history="$patient->latestHistory"/><button class="btn btn-primary mt-5">Save medical history</button></form></section>
            <section class="card"><div class="card-head"><h2>Earlier versions</h2></div>
                @forelse ($histories as $h)
                    <div class="border-b border-slate-100 px-5 py-3 text-sm last:border-0"><p class="font-medium">{{ $h->created_at->format('d M Y, h:i A') }} <span class="font-normal text-slate-500">by {{ $h->recorder->name }}</span></p>
                        <p>Conditions: {{ $h->conditionNames()->implode(', ') ?: 'none recorded' }}. Allergies: {{ $h->allergyNames()->implode(', ') ?: 'none recorded' }}.</p>
                        @foreach (['allergy_notes' => 'Reactions', 'sensitivities' => 'Sensitivity', 'sensitivity_notes' => 'Sensitivity details', 'current_medicines' => 'Medicines', 'previous_medical_history' => 'Medical', 'previous_dental_history' => 'Dental', 'notes' => 'Notes'] as $f => $l)@if ($h->$f)<p class="text-slate-600">{{ $l }}: {{ $h->$f }}</p>@endif @endforeach</div>
                @empty <x-empty>Nothing recorded yet.</x-empty> @endforelse</section>
        @endcan
    </div>

    @if ($clinical)
    <div x-show="tab === 'clinical'" x-cloak class="space-y-5">
        <script type="application/json" id="patient-chart">@json($chart, JSON_HEX_TAG | JSON_HEX_AMP)</script>
        <section class="card" x-data="patientChart"><div class="card-head"><div><h2>Dental chart</h2><p class="hint mt-1">Click a tooth to see its record. Changes are made in a consultation.</p></div>
            <div class="flex gap-2"><button type="button" class="chip chip-sm" :class="showPrimary && 'chip-on'" @click="showPrimary = !showPrimary">Milk teeth</button><button type="button" class="chip chip-sm" x-show="selected.length" x-cloak @click="selected = []">Clear</button></div></div>
            <x-dental-chart :conditions="\App\Models\ToothCondition::query()->active()->orderBy('sort_order')->get()"/>
            <template x-for="tooth in selected.filter((t) => !state.teeth[t] && !state.toothDiagnoses[t] && !toothTreatments(t).length)" :key="'n' + tooth"><p class="hint border-t border-slate-100 px-5 py-3" x-text="`Nothing recorded for tooth ${tooth}.`"></p></template>
            <x-tooth-history/></section>
        <section class="card"><div class="card-head"><h2>Consultations</h2></div>
            @if ($consultations->isEmpty()) <x-empty>No consultations yet.</x-empty> @else
            <div class="overflow-x-auto"><table class="table"><thead><tr><th>Date</th><th>Complaint</th><th>Diagnosis</th><th>Status</th><th></th></tr></thead><tbody>
                @foreach ($consultations as $c)<tr><td class="whitespace-nowrap">{{ $c->created_at->format('d M Y') }}</td><td>{{ $c->complaint ?: '–' }}</td><td>{{ $c->diagnoses->map(fn ($d) => $d->name.($d->tooth_number ? " ({$d->tooth_number})" : ''))->implode(', ') ?: '–' }}</td><td><x-badge :status="$c->status"/></td><td class="text-right"><a class="btn btn-secondary btn-sm" href="{{ route('consultations.show', $c) }}">Open</a></td></tr>@endforeach
            </tbody></table></div>@endif</section>
        <section class="card"><div class="card-head"><h2>Treatments</h2></div>
            @if ($treatments->isEmpty()) <x-empty>No treatments yet.</x-empty> @else
            <div class="overflow-x-auto"><table class="table"><thead><tr><th>Treatment</th><th>Tooth</th><th>Date</th><th>Sessions</th><th>Next session</th><th>Follow-up</th><th>Charges</th><th>Status</th></tr></thead><tbody>
                @foreach ($treatments as $t)<tr><td>{{ $t->name }}@if ($t->description)<p class="hint">{{ $t->description }}</p>@endif</td><td>{{ $t->teethLabel() ?: '–' }}</td><td>{{ $t->treatment_date?->format('d M Y') ?? '–' }}</td><td>{{ $t->sessions->count() }} of {{ $t->sessions_planned }}</td><td>{{ $t->next_session_date?->format('d M Y') ?? '–' }}</td><td>{{ $t->follow_up_date?->format('d M Y') ?? '–' }}</td><td class="tabular-nums">@money($t->charges)</td><td><x-badge :status="$t->status"/></td></tr>@endforeach
            </tbody></table></div>@endif</section>
    </div>
    @endif

    <div x-show="tab === 'billing'" x-cloak><section class="card"><div class="card-head"><h2>Bills</h2><p class="text-sm">Outstanding: <strong>@money($outstanding)</strong></p></div>
        @include('billing.table', ['invoices' => $invoices, 'showPatient' => false])</section></div>

    <div x-show="tab === 'consent'" x-cloak class="grid items-start gap-5 lg:grid-cols-2">
        <section class="card"><div class="card-head"><h2>Consent</h2></div>
            @foreach (\App\Enums\ConsentPurpose::cases() as $purpose)
                @php($latest = $patient->consents->firstWhere('purpose', $purpose))
                <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-3 text-sm last:border-0"><div><p class="font-medium">{{ $purpose->label() }}</p><p class="hint">{{ $latest ? ($latest->granted ? 'Given' : 'Withdrawn').' by '.$latest->given_by.' ('.$latest->relationship.', '.$latest->method.') on '.$latest->created_at->format('d M Y') : 'Not recorded' }}</p></div>
                    <x-badge :tone="$latest?->granted ? 'green' : ($latest ? 'red' : 'gray')">{{ $latest?->granted ? 'Given' : ($latest ? 'Withdrawn' : 'Not recorded') }}</x-badge></div>
            @endforeach
            @can('patients.manage')
            <form method="post" action="{{ route('patients.consents', $patient) }}" class="grid gap-4 border-t border-slate-100 p-5 md:grid-cols-2">@csrf
                <x-field name="purpose" label="Purpose" type="select" required>@foreach (\App\Enums\ConsentPurpose::cases() as $purpose)<option value="{{ $purpose->value }}">{{ $purpose->label() }}</option>@endforeach</x-field>
                <x-field name="granted" label="Decision" type="select" required><option value="1">Consent given</option><option value="0">Consent withdrawn</option></x-field>
                <x-field name="given_by" label="Given by" :value="$patient->isMinor() ? $patient->guardian_name : $patient->name" required/>
                <x-field name="relationship" label="Relationship to patient" :value="$patient->isMinor() ? ($patient->guardian_relation ?: 'Guardian') : 'Self'" required/>
                <x-field name="method" label="How" type="select" required><option value="written">Written</option><option value="verbal">Verbal</option><option value="digital">Digital</option></x-field>
                <div class="flex items-end"><button class="btn btn-primary">Record</button></div>
            </form>@endcan</section>
        <section class="card"><div class="card-head"><h2>Privacy</h2></div><div class="space-y-4 p-5 text-sm">
            @can('clinical.view')<div><p class="mb-2">Give the patient a copy of everything recorded about them.</p><a class="btn btn-secondary" href="{{ route('patients.export', $patient) }}">Download record (PDF)</a></div>@endcan
            @can('patients.archive')<form method="post" action="{{ route('patients.archive', $patient) }}" data-confirm="{{ $patient->archived_at ? 'Restore this profile?' : 'Archive this profile? It will no longer appear in searches, but its records are kept.' }}">@csrf<p class="mb-2">Archiving hides the profile from everyday use without deleting clinical records.</p><button class="btn btn-secondary">{{ $patient->archived_at ? 'Restore profile' : 'Archive profile' }}</button></form>@endcan
            <p class="hint">Every time this profile is opened, changed or exported is recorded in the audit log.</p></div></section>
    </div>

    @can('billing.manage')@foreach ($visits->flatMap->invoices->filter(fn ($i) => $i->status !== \App\Enums\InvoiceStatus::Cancelled && (float) $i->balance() > 0) as $i)<x-pay-modal :invoice="$i"/>@endforeach @endcan
    @can('patients.delete')
    <x-modal id="delete-patient" title="Delete {{ $patient->name }}">
        @if ($deletable)<form method="post" action="{{ route('patients.destroy', $patient) }}" class="space-y-4" data-confirm="Permanently delete {{ $patient->name }}? This cannot be undone.">@csrf @method('delete')<p class="text-sm">Only for a profile registered by mistake. This cannot be undone.</p><x-field name="confirm_code" label="Type {{ $patient->patient_code }} to confirm" autocomplete="off" required/><div class="flex justify-end gap-2"><button type="button" class="btn btn-secondary" data-close>Cancel</button><button class="btn btn-danger">Delete permanently</button></div></form>
        @else<p class="text-sm">This patient cannot be deleted, because visits, appointments or bills are recorded and must be kept. {{ $patient->archived_at ? 'The profile is already archived.' : 'You can archive the profile instead. It disappears from everyday lists and its records stay safe.' }}</p>
            <div class="mt-4 flex justify-end gap-2"><button type="button" class="btn btn-secondary" data-close>Cancel</button>@if (! $patient->archived_at && $user->can('patients.archive'))<form method="post" action="{{ route('patients.archive', $patient) }}">@csrf<button class="btn btn-primary">Archive profile</button></form>@endif</div>@endif
    </x-modal>
    @endcan
    @can('appointments.manage')@include('appointments.quick-book')@endcan
    @can('appointments.manage')
    <x-modal id="check-in" title="Check in {{ $patient->name }}">
        <form method="post" action="{{ route('visits.store', $patient) }}" class="space-y-4">@csrf
            <x-visit-reason :complaints="\App\Models\LookupOption::query()->active()->where('group', 'complaint')->orderBy('sort_order')->pluck('value')" :type="$patient->visits()->where('status', 'completed')->exists() ? 'follow_up' : 'new'"/>
            <button class="btn btn-primary w-full">Add to today's queue</button></form>
    </x-modal>
    @endcan
    @can('followups.manage')
    <x-modal id="follow-up" title="Add follow-up"><form method="post" action="{{ route('follow-ups.store', $patient) }}" class="space-y-4">@csrf
        <x-field name="due_date" label="Due date" type="date" min="{{ today()->toDateString() }}" required/><x-field name="reason" label="Reason"/><button class="btn btn-primary w-full">Add follow-up</button></form></x-modal>
    @endcan
</div>
</x-layout>
