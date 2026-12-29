<x-stats :stats="$stats"/>
<div class="mt-5 grid items-start gap-5 xl:grid-cols-3">
    <section class="card xl:col-span-2">
        <div class="card-head"><h2>Today's visits</h2>@include('dashboard.visit-counts')</div>
        @if ($visits->isEmpty())
            <x-empty>No one has checked in yet today.</x-empty>
        @else
            <div class="overflow-x-auto"><table class="table">
                <thead><tr><th>Token</th><th>Patient</th><th>Type</th><th>Status</th><th><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                @foreach ($visits as $visit)
                    <tr>
                        <td class="text-lg font-semibold tabular-nums">{{ $visit->token_number }}</td>
                        <td><a class="link" href="{{ route('patients.show', $visit->patient) }}">{{ $visit->patient->name }}</a><div class="hint"><span class="code">{{ $visit->patient->patient_code }}</span> · {{ $visit->patient->phoneLabel() }}@if ($visit->complaint) · {{ $visit->complaint }}@endif</div></td>
                        <td><x-badge :status="$visit->type"/></td>
                        <td><x-badge :status="$visit->status"/><div class="hint mt-0.5">since {{ ($visit->completed_at ?? $visit->started_at ?? $visit->checked_in_at)->format('h:i A') }}</div></td>
                        <td><div class="flex justify-end gap-2">
                            @if (in_array($visit->status->value, ['waiting', 'in_consultation']))
                                <a href="{{ route('patients.show', $visit->patient) }}#vitals" class="btn btn-secondary btn-sm">{{ $visit->vitals ? 'Vitals done' : 'Enter vitals' }}</a>
                            @endif
                            @if ($visit->status->value === 'waiting')
                                <form method="post" action="{{ route('visits.cancel', $visit) }}" data-confirm="Remove {{ $visit->patient->name }} from the queue?">@csrf<button class="btn btn-danger btn-sm">Remove</button></form>
                            @endif
                            @if ($invoice = $visit->invoices->firstWhere('status', '!=', \App\Enums\InvoiceStatus::Cancelled))
                                <a href="{{ route('invoices.show', $invoice) }}" class="btn btn-secondary btn-sm">{{ $invoice->status->label() }}</a>
                            @endif
                            @if ($visit->status->value !== 'cancelled' && (! $invoice || $toBill->contains($visit->patient_id)))
                                <a href="{{ route('invoices.create', [$visit->patient, 'visit' => $visit->id]) }}" class="btn {{ $visit->status->value === 'completed' ? 'btn-primary' : 'btn-secondary' }} btn-sm">Create bill</a>
                            @endif
                        </div></td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
        @endif
    </section>
    <section class="card">
        <div class="card-head"><h2>Next 7 days</h2><a href="{{ route('appointments.index') }}" class="link text-sm">Calendar</a></div>
        @forelse ($appointments->groupBy(fn ($a) => $a->starts_at->toDateString()) as $day => $list)
            <p class="border-b border-slate-100 bg-slate-50 px-5 py-1.5 text-[13px] font-medium text-slate-600">{{ $list[0]->starts_at->isToday() ? 'Today' : ($list[0]->starts_at->isTomorrow() ? 'Tomorrow' : $list[0]->starts_at->format('D, d M')) }}</p>
            @foreach ($list as $appointment)
                <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-3 last:border-0">
                    <div class="min-w-0"><p class="text-sm"><span class="code font-semibold">{{ $appointment->starts_at->format('h:i A') }}</span> <a class="link" href="{{ route('patients.show', $appointment->patient) }}">{{ $appointment->patient->name }}</a></p>
                        <p class="hint truncate">{{ $appointment->type->label() }}{{ $appointment->treatment ? ' · '.$appointment->treatment->name : '' }}</p></div>
                    <div class="flex shrink-0 gap-2"><a class="btn btn-secondary btn-sm" href="{{ route('appointments.show', $appointment) }}">Details</a>
                    @if ($appointment->starts_at->isToday())
                        <form method="post" action="{{ route('appointments.check-in', $appointment) }}">@csrf<button class="btn btn-primary btn-sm">Check in</button></form>
                    @endif</div>
                </div>
            @endforeach
        @empty
            <x-empty>Nothing booked for the next 7 days.</x-empty>
        @endforelse
    </section>
</div>
