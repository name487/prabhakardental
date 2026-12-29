<x-stats :stats="$stats"/>
@php($queue = $visits->whereIn('status', [\App\Enums\VisitStatus::InConsultation, \App\Enums\VisitStatus::Waiting])->sortBy(fn ($v) => $v->status->value === 'in_consultation' ? 0 : $v->token_number))
@if ($queue->isNotEmpty())
<section class="card mt-5">
    <div class="card-head"><h2>Patient queue</h2><p class="hint">{{ $queue->where('status', \App\Enums\VisitStatus::Waiting)->count() }} waiting</p></div>
    @foreach ($queue as $visit)
        <div class="flex flex-wrap items-center gap-x-5 gap-y-2 border-b border-slate-100 px-5 py-3.5 last:border-0">
            <span class="w-8 font-display text-xl font-semibold tabular-nums">{{ $visit->token_number }}</span>
            <div class="min-w-48 flex-1">
                <a class="link" href="{{ route('patients.show', $visit->patient) }}">{{ $visit->patient->name }}</a>
                <p class="hint"><span class="code">{{ $visit->patient->patient_code }}</span> · {{ $visit->patient->ageGender() }}@if ($visit->complaint) · {{ $visit->complaint }}@endif</p>
            </div>
            <div class="flex min-w-40 flex-wrap gap-1.5">
                @foreach ($visit->patient->latestHistory?->allergyNames() ?? [] as $allergy)<x-badge tone="red">Allergy: {{ $allergy }}</x-badge>@endforeach
                @foreach ($visit->patient->latestHistory?->conditions->where('type', 'condition')->where('is_alert', true) ?? [] as $condition)<x-badge tone="amber">{{ $condition->name }}</x-badge>@endforeach
            </div>
            <span class="hint">{{ $visit->vitals?->bloodPressure() ? 'BP '.$visit->vitals->bloodPressure() : 'No BP recorded' }}</span>
            <x-badge :status="$visit->type"/>
            <x-badge :status="$visit->status"/>
            @if ($visit->consultation)
                <a class="btn btn-primary" href="{{ route('consultations.show', $visit->consultation) }}">Continue</a>
            @else
                <form method="post" action="{{ route('visits.start', $visit) }}">@csrf<button class="btn btn-primary">Start consultation</button></form>
            @endif
        </div>
    @endforeach
</section>
@endif
<div class="mt-5 grid items-start gap-4 lg:grid-cols-2">
    <section class="card">
        <div class="card-head"><h2>Today's appointments</h2><a class="nav-item min-h-0 text-[13px]" href="{{ route('appointments.index') }}">Open calendar</a></div>
        @forelse ($appointments as $a)
            <div class="mx-5 flex flex-wrap items-center gap-x-3 gap-y-2 border-t border-slate-200 py-3 text-sm first-of-type:border-t-0">
                <span class="code w-17 shrink-0 text-brand-700">{{ $a->starts_at->format('h:i A') }}</span>
                <div class="min-w-40 flex-1"><a class="font-semibold text-slate-900 hover:underline" href="{{ $a->visit?->consultation ? route('consultations.show', $a->visit->consultation) : route('patients.show', $a->patient) }}">{{ $a->patient->name }}</a>
                    <p class="hint"><span class="code">{{ $a->patient->patient_code }}</span> · {{ $a->patient->phoneLabel() }}</p>
                    <p class="hint">{{ collect([$a->treatment?->name, $a->complaint])->filter()->implode(' · ') ?: 'Consultation' }}</p></div>
                <x-badge :status="$a->type"/>
                @if ($a->status->value !== 'booked')<x-badge :status="$a->status"/>@endif
                <a class="btn btn-secondary btn-sm" href="{{ route('appointments.show', $a) }}">Details</a>
                @if ($a->status->value === 'booked')<a class="btn btn-primary btn-sm" href="{{ route('visits.create', ['patient' => $a->patient_id]) }}">Start visit</a>@endif
            </div>
        @empty <x-empty>No appointments today. Walk-in patients start from <strong>Start a visit</strong>.</x-empty> @endforelse
    </section>
    <div class="space-y-4">
    <section class="card">
        <div class="card-head"><h2>Today's scheduled treatments</h2><span class="badge tone-gray">{{ $scheduled->count() }}</span></div>
        @forelse ($scheduled as $row)
            <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-3 text-sm last:border-0">
                <div><a class="link" href="{{ route('patients.show', $row['patient']) }}">{{ $row['patient']->name }}</a><p class="hint">{{ $row['name'] }}</p></div>
                <span class="whitespace-nowrap text-slate-600 tabular-nums">{{ $row['time']?->format('h:i A') ?? 'Session due, not booked' }}</span>
            </div>
        @empty <x-empty>No treatments scheduled today.</x-empty> @endforelse
    </section>
    <section class="card">
        <div class="card-head"><h2>Next 7 days</h2><span class="badge tone-gray">{{ $upcoming->count() }} booked</span></div>
        @forelse ($upcoming->take(8) as $a)
            <a href="{{ route('appointments.show', $a) }}" class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-3 text-sm last:border-0 hover:bg-slate-50">
                <span class="min-w-0"><span class="block font-medium text-brand-700">{{ $a->patient->name }}</span><span class="hint block truncate">{{ $a->treatment?->name ?? $a->type->label() }}</span></span>
                <span class="text-right whitespace-nowrap text-slate-600">{{ $a->starts_at->format('D, d M') }}<span class="block tabular-nums">{{ $a->starts_at->format('h:i A') }}</span></span>
            </a>
        @empty <x-empty>Nothing booked for the next 7 days.</x-empty> @endforelse
    </section>
    </div>
</div>
@php($seen = $visits->where('status', '!=', \App\Enums\VisitStatus::Cancelled))
<section class="card mt-5">
    <div class="card-head"><div><h2>Today's visits</h2>@include('dashboard.visit-counts')</div><a class="nav-item min-h-0 text-[13px]" href="{{ route('patients.index') }}">All patients</a></div>
    @if ($seen->isEmpty())
        <x-empty>No visits recorded today.</x-empty>
    @else
        <div class="overflow-x-auto"><table class="table">
            <thead><tr><th>Time</th><th>Patient</th><th>Status</th><th>Bill</th><th>Follow-up</th></tr></thead>
            <tbody>@foreach ($seen->sortByDesc('checked_in_at') as $visit)
                @php($bill = $visit->invoices->firstWhere('status', '!=', \App\Enums\InvoiceStatus::Cancelled))@php($next = $visit->consultation?->followUp)
                <tr><td class="code whitespace-nowrap">{{ $visit->checked_in_at->format('h:i A') }}</td>
                    <td><a class="link" href="{{ route('patients.show', $visit->patient) }}">{{ $visit->patient->name }}</a> <span class="hint code">{{ $visit->patient->patient_code }}</span></td>
                    <td><x-badge :status="$visit->status"/></td>
                    <td>@if ($bill)<a href="{{ route('invoices.show', $bill) }}"><x-badge :status="$bill->status"/></a>@else<a class="link" href="{{ route('invoices.create', [$visit->patient, 'visit' => $visit->id]) }}">Create bill</a>@endif</td>
                    <td>@if ($next?->appointment)<a href="{{ route('appointments.show', $next->appointment) }}"><x-badge tone="teal">{{ $next->appointment->starts_at->format('d M, h:i A') }}</x-badge></a>@elseif ($next)Due {{ $next->due_date->format('d M') }}@else–@endif</td></tr>
            @endforeach</tbody>
        </table></div>
    @endif
</section>
<div class="mt-5 grid items-start gap-4 lg:grid-cols-2">
    <section class="card">
        <div class="card-head"><h2>Pending sessions <span class="badge tone-gray ml-1 font-sans">{{ $pendingCount }}</span></h2><a class="link text-sm" href="{{ route('follow-ups.index', ['tab' => 'sessions']) }}">See all</a></div>
        @forelse ($pendingSessions as $t)
            <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-3 text-sm last:border-0">
                <div><a class="link" href="{{ route('patients.show', $t->patient) }}">{{ $t->patient->name }}</a><p class="hint">{{ $t->name }}{{ $t->teethLabel() ? ' · tooth '.$t->teethLabel() : '' }}</p></div>
                <span class="whitespace-nowrap {{ $t->next_session_date?->isPast() && ! $t->next_session_date->isToday() ? 'font-medium text-red-700' : 'text-slate-600' }}">{{ $t->next_session_date?->format('d M Y') ?? 'Not scheduled' }}</span>
            </div>
        @empty <x-empty>No open treatments.</x-empty> @endforelse
    </section>
    <section class="card">
        <div class="card-head"><h2>Overdue follow-ups <span class="badge {{ $overdueCount ? 'tone-red' : 'tone-gray' }} ml-1 font-sans">{{ $overdueCount }}</span></h2><a class="link text-sm" href="{{ route('follow-ups.index', ['tab' => 'overdue']) }}">See all</a></div>
        @forelse ($overdue as $f)
            <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-3 text-sm last:border-0">
                <div><a class="link" href="{{ route('patients.show', $f->patient) }}">{{ $f->patient->name }}</a><p class="hint">{{ $f->reason }}</p></div>
                <span class="font-medium whitespace-nowrap text-red-700">{{ $f->due_date->format('d M Y') }}</span>
            </div>
        @empty <x-empty>No overdue follow-ups.</x-empty> @endforelse
    </section>
</div>
