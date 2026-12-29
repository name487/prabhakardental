@php($user = auth()->user())
<x-layout :title="$patient->name">
<div x-data="{ tab: location.hash.slice(1) || 'overview' }" x-init="$watch('tab', t => history.replaceState(null, '', '#' + t))">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <a href="{{ route('patients.index') }}" class="round" aria-label="All patients"><span aria-hidden="true">←</span></a>
                <span class="avatar avatar-lg" aria-hidden="true">{{ $patient->initials() }}</span>
                <div><p class="eyebrow">Patient file · <span class="code">{{ $patient->patient_code }}</span></p>
                <h1>{{ $patient->name }}</h1>
                <p class="mt-0.5 text-sm text-slate-600">{{ $patient->ageGender() }} · <x-phone :patient="$patient"/>@if ($patient->blood_group) · {{ $patient->blood_group }}@endif · Registered {{ $patient->registered_on->format('d M Y') }}</p></div>
            </div>
            <div class="flex flex-wrap gap-2">
                @if ($user->can('appointments.manage') && ! $patient->archived_at)
                    @if ($todayVisit && $todayVisit->status->value !== 'completed')
                        <span class="btn border border-slate-200 bg-slate-50">Token {{ $todayVisit->token_number }} · {{ $todayVisit->status->label() }}</span>
                        @can('clinical.manage')<form method="post" action="{{ route('visits.start', $todayVisit) }}">@csrf<button class="btn btn-primary">Open consultation</button></form>@endcan
                    @else
                        <a href="{{ route('visits.create', ['patient' => $patient->id]) }}" class="btn btn-primary">Start visit</a>
                        <button type="button" class="btn btn-secondary" data-open="check-in">Check in only</button>
                    @endif
                    <a href="{{ route('appointments.create', ['patient' => $patient->id]) }}" class="btn btn-secondary">Book appointment</a>
                @endif
                @can('billing.manage')<a href="{{ route('invoices.create', $patient) }}" class="btn btn-secondary">Create bill</a>@endcan
                @can('patients.manage')<a href="{{ route('patients.edit', $patient) }}" class="btn btn-secondary">Edit details</a>@endcan
            </div>
    </div>
    @if ($patient->archived_at)<p class="mb-5"><x-badge tone="gray">Archived</x-badge></p>@endif
    @if ((float) $outstanding > 0)<div class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-amber-300 bg-amber-50 px-5 py-3 text-sm text-amber-900"><span><strong>@money($outstanding)</strong> balance due</span><button type="button" class="btn btn-secondary btn-sm" @click="tab = 'billing'">See bills</button></div>@endif
        <div class="mb-5 flex overflow-x-auto border-b border-slate-200" role="tablist">
            @foreach (array_filter(['overview' => 'Overview', 'vitals' => 'Vitals & medical history', 'clinical' => $clinical ? 'Consultations & treatment' : null, 'billing' => 'Bills', 'consent' => 'Consent & privacy']) as $key => $label)
                <button type="button" role="tab" class="tab" :class="tab === '{{ $key }}' && 'tab-on'" :aria-selected="tab === '{{ $key }}'" @click="tab = '{{ $key }}'">{{ $label }}</button>
            @endforeach
            <a class="tab" href="{{ route('patients.timeline', $patient) }}">Full history</a>
        </div>

    @php($history = $patient->latestHistory)
    <div x-show="tab === 'overview'" class="grid items-start gap-5 lg:grid-cols-[21rem_minmax(0,1fr)]">
      <div class="space-y-5">
        <section class="card"><div class="card-head"><h2>Medical profile</h2><button type="button" class="link text-sm" @click="tab = 'vitals'">Update</button></div>
            <div class="flex flex-wrap gap-1.5 px-5 pt-4"><x-patient-alerts :history="$history"/></div>
            <dl class="space-y-3 p-5 text-sm [&_dt]:text-xs [&_dt]:text-slate-500">
                @foreach (['Reaction notes' => $history?->allergy_notes, 'Tooth sensitivity' => $history ? implode(', ', $history->sensitivityNames()) : null, 'Sensitivity details' => $history?->sensitivity_notes, 'Taking now' => $history?->current_medicines, 'Latest vital signs' => $patient->latestVitals ? $patient->latestVitals->summary().' ('.$patient->latestVitals->created_at->format('d M Y').')' : null] as $label => $value)
                    <div><dt>{{ $label }}</dt><dd class="whitespace-pre-line">{{ $value ?: '–' }}</dd></div>
                @endforeach
            </dl></section>
        <section class="card"><div class="card-head"><h2>Contact</h2></div>
            <dl class="grid grid-cols-[6.5rem_1fr] gap-x-3 gap-y-2.5 p-5 text-sm">
                @foreach (['Date of birth' => $patient->dob_is_estimated ? 'About '.$patient->date_of_birth->year.' (from age)' : $patient->date_of_birth->format('d M Y'), 'Address' => $patient->address, 'Email' => $patient->email, 'Emergency contact' => trim($patient->emergency_contact_name.' '.$patient->emergency_contact_phone), 'Guardian' => trim($patient->guardian_name.($patient->guardian_relation ? " ({$patient->guardian_relation})" : '').' '.$patient->guardian_phone)] as $label => $value)
                    <dt class="text-slate-500">{{ $label }}</dt><dd class="whitespace-pre-line">{{ $value ?: '–' }}</dd>
                @endforeach
            </dl></section>
        <section class="card"><div class="card-head"><h2>Appointments</h2></div>
            @forelse ($appointments as $a)
                <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-3 text-sm last:border-0"><div><p class="font-medium">{{ $a->starts_at->format('d M Y, h:i A') }}</p><p class="hint">{{ $a->type->label() }}{{ $a->treatment ? ' · '.$a->treatment->name : '' }}</p></div>
                    <div class="flex items-center gap-2"><x-badge :status="$a->status"/>@can('appointments.manage')<a class="link" href="{{ route('appointments.show', $a) }}">Open</a>@endcan</div></div>
            @empty <x-empty>No appointments.</x-empty> @endforelse
        </section>
        <section class="card"><div class="card-head"><h2>Follow-ups</h2>@can('followups.manage')<button type="button" class="btn btn-secondary btn-sm" data-open="follow-up">Add follow-up</button>@endcan</div>
            @forelse ($followUps as $f)
                <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-3 text-sm last:border-0"><div><p class="font-medium">{{ $f->due_date->format('d M Y') }}</p><p class="hint">{{ $f->reason }}</p></div><x-badge :status="$f->status"/></div>
            @empty <x-empty>No follow-ups.</x-empty> @endforelse
        </section>
      </div>
      <div class="space-y-5">
        <section class="card"><div class="card-head"><h2>Visit history</h2><p class="hint">{{ $visits->count() }} {{ Str::plural('visit', $visits->count()) }}</p></div>
            @forelse ($visits as $v)
                @php($c = $consultations->firstWhere('visit_id', $v->id))
                <details class="border-b border-slate-100 last:border-0" @if ($loop->first) open @endif>
                    <summary class="flex flex-wrap items-center gap-x-3 gap-y-1 px-5 py-3.5 text-sm hover:bg-slate-50"><span class="code font-semibold">{{ $v->visit_date->format('d M Y') }}</span><span class="flex-1">{{ $c?->diagnoses->pluck('name')->unique()->implode(', ') ?: ($v->complaint ?: $v->type->label()) }}</span><x-badge :status="$v->type"/><x-badge :status="$v->status"/></summary>
                    <div class="space-y-3 px-5 pb-5 text-sm">
                        <dl class="grid gap-x-4 gap-y-1.5 sm:grid-cols-[8rem_1fr] [&_dt]:text-slate-500">
                            <dt>Complaint</dt><dd class="whitespace-pre-line">{{ $c?->complaint ?: ($v->complaint ?: '–') }}</dd>
                            @if ($v->vitals)<dt>Vital signs</dt><dd>{{ $v->vitals->summary() }}</dd>@endif
                            @if ($c)
                                <dt>Findings</dt><dd class="whitespace-pre-line">{{ $c->findings ?: '–' }}</dd>
                                <dt>Diagnosis</dt><dd>{{ $c->diagnoses->map(fn ($d) => $d->name.($d->tooth_number ? " ({$d->tooth_number})" : ''))->implode(', ') ?: '–' }}</dd>
                                <dt>Treatment</dt><dd>@forelse ($c->treatments as $t)<span class="block">{{ $t->name }}{{ $t->teethLabel() ? ' (tooth '.$t->teethLabel().')' : '' }} <x-badge :status="$t->status"/></span>@empty – @endforelse</dd>
                                @if ($c->treatment_plan)<dt>Plan</dt><dd class="whitespace-pre-line">{{ $c->treatment_plan }}</dd>@endif
                                @foreach ($c->prescriptions->where('status', \App\Enums\PrescriptionStatus::Approved) as $p)<dt>Medicines</dt><dd>{{ $p->items->map(fn ($i) => trim("{$i->name} {$i->strength}").': '.implode(', ', array_filter([$i->dosage, $i->frequency, $i->duration])))->implode('; ') ?: 'None' }}</dd>@if ($p->clinical_advice || $p->special_instructions)<dt>Instructions</dt><dd class="whitespace-pre-line">{{ trim($p->clinical_advice."\n".$p->special_instructions) }}</dd>@endif @endforeach
                                @if ($c->followUp)<dt>Follow-up</dt><dd>{{ $c->followUp->appointment ? 'Booked for '.$c->followUp->appointment->starts_at->format('d M Y, h:i A') : 'Due '.$c->followUp->due_date->format('d M Y') }}</dd>@endif
                            @endif
                            @foreach ($v->invoices->where('status', '!=', \App\Enums\InvoiceStatus::Cancelled) as $i)
                                <dt>Bill <a class="link code" href="{{ route('invoices.show', $i) }}">{{ $i->invoice_number }}</a></dt>
                                <dd>{{ $i->items->map(fn ($item) => $item->description.' '.\App\Support\Money::format($item->amount))->implode(', ') }}<span class="block">Total @money($i->total), paid @money($i->amount_paid) @if ((float) $i->balance() > 0)<x-badge tone="amber">Due @money($i->balance())</x-badge>@else<x-badge tone="green">Paid</x-badge>@endif</span></dd>
                            @endforeach
                        </dl>
                        <div class="flex flex-wrap gap-2">
                            @if ($c)<a class="btn btn-secondary btn-sm" href="{{ route('consultations.show', $c) }}">{{ $c->isDraft() ? 'Resume visit' : 'Open consultation' }}</a>@foreach ($c->prescriptions->where('status', \App\Enums\PrescriptionStatus::Approved) as $p)<a class="btn btn-secondary btn-sm" target="_blank" href="{{ route('prescriptions.pdf', $p) }}">Prescription PDF</a>@endforeach @endif
                            @foreach ($v->invoices->where('status', '!=', \App\Enums\InvoiceStatus::Cancelled) as $i)@if ((float) $i->balance() > 0)@can('billing.manage')<button type="button" class="btn btn-primary btn-sm" data-open="pay-{{ $i->id }}">Record payment</button>@endcan @endif<a class="btn btn-secondary btn-sm" target="_blank" href="{{ route('invoices.pdf', $i) }}">Bill PDF</a>@endforeach
                        </div>
                    </div>
                </details>
            @empty <x-empty>No visits yet.</x-empty> @endforelse</section>
        @can('prescriptions.print')
            <section class="card"><div class="card-head"><h2>Prescriptions</h2></div>
                @forelse ($prescriptions as $p)
                    <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-3 text-sm last:border-0"><div><p class="font-medium">{{ $p->prescription_number }} @if ($p->status->value === 'superseded')<x-badge :status="$p->status"/>@endif</p><p class="hint">{{ $p->approved_at->format('d M Y') }}{{ $clinical ? ' · '.$p->items->pluck('name')->implode(', ') : '' }}</p></div>
                        <div class="flex gap-2"><a class="btn btn-secondary btn-sm" target="_blank" href="{{ route('prescriptions.pdf', $p) }}">Print</a><a class="btn btn-secondary btn-sm" href="{{ route('prescriptions.pdf', [$p, 'download' => 1]) }}">Download</a></div></div>
                @empty <x-empty>No prescriptions.</x-empty> @endforelse
            </section>
        @endcan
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
        <section class="card"><div class="card-head"><h2>Consultations</h2></div>
            @if ($consultations->isEmpty()) <x-empty>No consultations yet.</x-empty> @else
            <div class="overflow-x-auto"><table class="table"><thead><tr><th>Date</th><th>Complaint</th><th>Diagnosis</th><th>Status</th><th></th></tr></thead><tbody>
                @foreach ($consultations as $c)<tr><td class="whitespace-nowrap">{{ $c->created_at->format('d M Y') }}</td><td>{{ $c->complaint ?: '–' }}</td><td>{{ $c->diagnoses->map(fn ($d) => $d->name.($d->tooth_number ? " ({$d->tooth_number})" : ''))->implode(', ') ?: '–' }}</td><td><x-badge :status="$c->status"/></td><td class="text-right"><a class="btn btn-secondary btn-sm" href="{{ route('consultations.show', $c) }}">Open</a></td></tr>@endforeach
            </tbody></table></div>@endif</section>
        <section class="card"><div class="card-head"><h2>Treatments</h2></div>
            @if ($treatments->isEmpty()) <x-empty>No treatments yet.</x-empty> @else
            <div class="overflow-x-auto"><table class="table"><thead><tr><th>Treatment</th><th>Tooth</th><th>Date</th><th>Sessions</th><th>Next session</th><th>Charges</th><th>Status</th></tr></thead><tbody>
                @foreach ($treatments as $t)<tr><td>{{ $t->name }}</td><td>{{ $t->teethLabel() ?: '–' }}</td><td>{{ $t->treatment_date?->format('d M Y') ?? '–' }}</td><td>{{ $t->sessions->count() }} of {{ $t->sessions_planned }}</td><td>{{ $t->next_session_date?->format('d M Y') ?? '–' }}</td><td class="tabular-nums">@money($t->charges)</td><td><x-badge :status="$t->status"/></td></tr>@endforeach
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
            @can('patients.delete')<div class="border-t border-slate-100 pt-4"><p class="mb-2 font-medium text-red-700">Delete this patient</p>
                @if ($deletable)<form method="post" action="{{ route('patients.destroy', $patient) }}" class="space-y-3" data-confirm="Permanently delete {{ $patient->name }}? This cannot be undone.">@csrf @method('delete')<p>Only for a profile registered by mistake. This cannot be undone.</p><x-field name="confirm_code" label="Type {{ $patient->patient_code }} to confirm" autocomplete="off" required/><button class="btn btn-danger">Delete permanently</button></form>
                @else<p class="hint">Not available, because visits, appointments or bills are recorded. Archive the profile instead.</p>@endif</div>@endcan
            <p class="hint">Every time this profile is opened, changed or exported is recorded in the audit log.</p></div></section>
    </div>

    @can('billing.manage')@foreach ($visits->flatMap->invoices->filter(fn ($i) => $i->status !== \App\Enums\InvoiceStatus::Cancelled && (float) $i->balance() > 0) as $i)<x-pay-modal :invoice="$i"/>@endforeach @endcan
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
