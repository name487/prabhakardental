{{-- Who is in the chair: kept beside every step of the visit. With `open` it is the main panel and takes a form in its slot. --}}
@props(['patient', 'visit' => null, 'open' => false])
@php
    $history = $patient->latestHistory;
    $vitals = $patient->latestVitals;
    $next = $patient->appointments()->where('status', 'booked')->where('starts_at', '>=', now())->orderBy('starts_at')->first();
    $earlier = $patient->visits()->where('status', 'completed')->when($visit, fn ($q) => $q->whereKeyNot($visit->id))->latest('visit_date')->latest('id')->get(['id', 'visit_date', 'type']);
    $clinical = auth()->user()->can('clinical.view');
    $recent = $clinical ? $earlier->take(5)->load(['consultation.diagnoses', 'consultation.treatments.teeth', 'consultation.prescriptions' => fn ($q) => $q->with('items')->where('status', 'approved')]) : $earlier->take(3);
    $balance = $patient->outstandingBalance();
@endphp
<aside class="card p-5 text-sm {{ $open ? 'bg-slate-50!' : 'lg:sticky lg:top-20 lg:max-h-[calc(100vh-6rem)] lg:overflow-y-auto' }}" aria-label="Patient summary">
    <div class="flex items-center gap-3">
        <span class="avatar" aria-hidden="true">{{ $patient->initials() }}</span>
        <div class="min-w-0"><a href="{{ route('patients.show', $patient) }}" class="block font-semibold text-slate-900 hover:underline">{{ $patient->name }}</a><p class="text-slate-500"><span class="code">{{ $patient->patient_code }}</span> · {{ $patient->ageGender() }} · {{ $patient->phoneLabel() }}</p></div>
    </div>
    <div class="mt-3 flex flex-wrap gap-1.5"><x-patient-alerts :history="$history"/></div>
    @if ($history?->allergy_notes)<p class="mt-3 rounded-lg bg-red-50 px-3 py-2 text-[13px] text-red-900">{{ $history->allergy_notes }}</p>@endif
    <dl class="facts mt-3">
        <dt>Vitals</dt><dd>{{ $vitals?->summary() ?? 'Not recorded' }}@if ($vitals)<span class="block text-xs text-slate-500">{{ $vitals->created_at->isToday() ? 'Today at '.$vitals->created_at->format('h:i A') : $vitals->created_at->format('d M Y') }}</span>@endif</dd>
        <dt>Visits</dt><dd>{{ $earlier->isEmpty() ? 'First visit' : $earlier->count().' · last on '.$earlier->first()->visit_date->format('d M Y') }}</dd>
        @if ($history?->sensitivityNames() && $history->sensitivity_notes)<dt>Sensitivity</dt><dd>{{ $history->sensitivity_notes }}</dd>@endif
        @if ($history?->current_medicines)<dt>Taking</dt><dd class="whitespace-pre-line">{{ $history->current_medicines }}</dd>@endif
        @if ($next)<dt>Next</dt><dd>{{ $next->starts_at->format('d M Y, h:i A') }}</dd>@endif
        @if ((float) $balance > 0)<dt>Due</dt><dd class="font-semibold text-red-700">@money($balance)</dd>@endif
    </dl>
    @if ($recent->isNotEmpty())
        <p class="eyebrow mt-4 mb-0">Previous visits</p>
        @foreach ($recent as $past)
            @php($c = $clinical ? $past->consultation : null)
            <div class="grid grid-cols-[5.5rem_1fr] gap-2 py-2.5 {{ $loop->first ? '' : 'border-t border-slate-200' }}"><span class="code text-slate-500">{{ $past->visit_date->format('d M Y') }}</span>
                <div><p class="font-semibold text-slate-900">{{ $c?->diagnoses->map(fn ($d) => $d->name.($d->tooth_number ? " ({$d->tooth_number})" : ''))->implode(', ') ?: $past->type->label() }}</p>
                    @if ($c?->treatments->isNotEmpty())<p class="text-slate-500">{{ $c->treatments->map(fn ($t) => $t->name.($t->teethLabel() ? " ({$t->teethLabel()})" : ''))->implode(', ') }}</p>@endif
                    @if ($c && $medicines = $c->prescriptions->flatMap->items->pluck('name')->unique()->implode(', '))<p class="text-slate-500">Rx: {{ $medicines }}</p>@endif</div></div>
        @endforeach
    @endif
    {{ $slot }}
</aside>
