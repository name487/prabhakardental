{{-- Who is in the chair: kept beside every step of the visit. --}}
@props(['patient', 'visit' => null])
@php
    $history = $patient->latestHistory;
    $vitals = $patient->latestVitals;
    $next = $patient->appointments()->where('status', 'booked')->where('starts_at', '>=', now())->orderBy('starts_at')->first();
    $earlier = $patient->visits()->where('status', 'completed')->when($visit, fn ($q) => $q->whereKeyNot($visit->id))->latest('visit_date')->latest('id')->get(['id', 'visit_date', 'type']);
    $clinical = auth()->user()->can('clinical.view');
    $recent = $clinical ? $earlier->take(5)->load(['consultation.diagnoses', 'consultation.treatments.teeth', 'consultation.prescriptions' => fn ($q) => $q->with('items')->where('status', 'approved')]) : $earlier->take(3);
    $balance = $patient->outstandingBalance();
@endphp
<aside class="card text-sm lg:sticky lg:top-20 lg:max-h-[calc(100vh-6rem)] lg:overflow-y-auto" aria-label="Patient summary">
    <div class="flex items-center gap-3 p-4">
        <span class="avatar avatar-lg" aria-hidden="true">{{ $patient->initials() }}</span>
        <div class="min-w-0"><a href="{{ route('patients.show', $patient) }}" class="block font-display text-[1.05rem] leading-tight font-semibold text-slate-900 hover:underline">{{ $patient->name }}</a><p class="mt-0.5 text-slate-500"><span class="code">{{ $patient->patient_code }}</span></p><p class="text-slate-500">{{ $patient->ageGender() }} · {{ $patient->phoneLabel() }}</p></div>
    </div>
    <div class="flex flex-wrap gap-1.5 px-4 pb-4"><x-patient-alerts :history="$history"/></div>
    @if ($history?->allergy_notes)<p class="mx-4 mb-4 rounded-lg bg-red-50 px-3 py-2 text-[13px] text-red-900">{{ $history->allergy_notes }}</p>@endif
    <dl class="space-y-3 border-t border-slate-100 p-4 [&_dt]:text-xs [&_dt]:text-slate-500">
        <div><dt>Vital signs</dt>@if ($vitals)<dd>{{ $vitals->summary() }}</dd><dd class="text-xs text-slate-500">{{ $vitals->created_at->isToday() ? 'Today at '.$vitals->created_at->format('h:i A') : 'From '.$vitals->created_at->format('d M Y') }}</dd>@else<dd>Not recorded</dd>@endif</div>
        @if ($history?->sensitivities)<div><dt>Tooth sensitivity</dt><dd>{{ implode(', ', $history->sensitivityNames()) ?: $history->sensitivities }}</dd>@if ($history->sensitivity_notes)<dd class="text-slate-500">{{ $history->sensitivity_notes }}</dd>@endif</div>@endif
        @if ($history?->current_medicines)<div><dt>Taking now</dt><dd class="whitespace-pre-line">{{ $history->current_medicines }}</dd></div>@endif
        <div><dt>Next appointment</dt><dd>{{ $next?->starts_at->format('d M Y, h:i A') ?? 'None booked' }}</dd></div>
        @if ((float) $balance > 0)<div><dt>Balance due</dt><dd class="font-semibold text-red-700">@money($balance)</dd></div>@endif
        <div><dt>Earlier visits</dt><dd>{{ $earlier->count() ?: 'First visit' }}</dd>
            @foreach ($recent as $past)
                @php($c = $clinical ? $past->consultation : null)
                <dd class="mt-2 border-t border-slate-100 pt-2"><span class="code text-slate-500">{{ $past->visit_date->format('d M Y') }}</span>
                    <span class="block font-medium">{{ $c?->diagnoses->map(fn ($d) => $d->name.($d->tooth_number ? " ({$d->tooth_number})" : ''))->implode(', ') ?: $past->type->label() }}</span>
                    @if ($c?->treatments->isNotEmpty())<span class="block text-slate-500">{{ $c->treatments->map(fn ($t) => $t->name.($t->teethLabel() ? " ({$t->teethLabel()})" : ''))->implode(', ') }}</span>@endif
                    @if ($c && $medicines = $c->prescriptions->flatMap->items->pluck('name')->unique()->implode(', '))<span class="block text-slate-500">Rx: {{ $medicines }}</span>@endif</dd>
            @endforeach</div>
    </dl>
</aside>
