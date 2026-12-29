@php($user = auth()->user())
@php($status = $appointment->status->value)
<x-layout title="Appointment">
    <x-page-head eyebrow="Appointment" :title="$patient->name" :back="route('appointments.index', ['date' => $appointment->starts_at->toDateString()])">
        <a href="{{ route('patients.show', $patient) }}" class="btn btn-secondary">Open records</a>
        @if ($status === 'booked')
            <a href="{{ route('appointments.edit', $appointment) }}" class="btn btn-secondary">Change time or details</a>
            @if ($appointment->starts_at->isToday())<a href="{{ route('visits.create', ['patient' => $patient->id]) }}" class="btn btn-primary">Start visit</a>@endif
        @elseif (in_array($status, ['cancelled', 'no_show']))
            <a href="{{ route('appointments.create', ['again' => $appointment->id]) }}" class="btn btn-primary">Book again</a>
        @elseif ($appointment->visit?->consultation && $user->can('clinical.view'))
            <a href="{{ route('consultations.show', $appointment->visit->consultation) }}" class="btn btn-primary">Open consultation</a>
        @endif
    </x-page-head>
    <div class="grid items-start gap-5 lg:grid-cols-[1fr_20rem]">
        <section class="card">
            <div class="card-head"><h2>{{ $appointment->starts_at->format('l, d F Y') }}</h2><x-badge :status="$appointment->status"/></div>
            <div class="flex flex-wrap gap-1.5 px-5 pt-4"><x-patient-alerts :history="$patient->latestHistory"/></div>
            <dl class="grid grid-cols-[8rem_1fr] gap-x-4 gap-y-2.5 p-5 text-sm [&_dt]:text-slate-500">
                <dt>Time</dt><dd class="font-semibold tabular-nums">{{ $appointment->starts_at->format('h:i A') }} to {{ $appointment->ends_at->format('h:i A') }}</dd>
                <dt>Patient</dt><dd><span class="code">{{ $patient->patient_code }}</span> · {{ $patient->ageGender() }} · <a class="link" href="tel:{{ $patient->mobile }}">{{ $patient->mobile }}</a></dd>
                <dt>Treatment</dt><dd>{{ $appointment->treatment?->name ?? 'Consultation only' }}</dd>
                <dt>Reason</dt><dd>{{ $appointment->complaint ?: '–' }}</dd>
                <dt>Notes</dt><dd class="whitespace-pre-line">{{ $appointment->notes ?: '–' }}</dd>
                <dt>Type</dt><dd>{{ $appointment->followUp ? 'Follow-up from an earlier visit' : $appointment->type->label() }}@if ($repeat) <x-badge tone="teal">Repeat patient · {{ $repeat }} {{ Str::plural('visit', $repeat) }}</x-badge>@endif</dd>
                @if ($appointment->cancel_reason)<dt>Why cancelled</dt><dd>{{ $appointment->cancel_reason }}</dd>@endif
                <dt>Booked by</dt><dd>{{ $appointment->creator->name }}, {{ $appointment->created_at->format('d M Y') }}</dd>
            </dl>
        </section>
        @if ($status === 'booked')
        <div class="space-y-5">
            @if ($appointment->starts_at->isToday())<form method="post" action="{{ route('appointments.check-in', $appointment) }}" class="card space-y-3 p-5">@csrf<h2>Patient is here?</h2><p class="hint">Adds them to today's queue without opening the visit steps.</p><button class="btn btn-secondary w-full">Check in</button></form>@endif
            <section class="card space-y-3 p-5"><h2>Not coming?</h2>
                <form method="post" action="{{ route('appointments.close', $appointment) }}" class="space-y-3" data-confirm="Cancel this appointment?">@csrf<input type="hidden" name="status" value="cancelled">
                    <select name="cancel_reason" class="input" aria-label="Reason for cancelling">@foreach ($cancelReasons as $reason)<option>{{ $reason }}</option>@endforeach</select><button class="btn btn-danger w-full">Cancel appointment</button></form>
                @if ($appointment->starts_at->isPast())<form method="post" action="{{ route('appointments.close', $appointment) }}" data-confirm="Mark as no show?">@csrf<input type="hidden" name="status" value="no_show"><button class="btn btn-secondary w-full">Did not come</button></form>@endif
            </section>
        </div>
        @endif
    </div>
</x-layout>
