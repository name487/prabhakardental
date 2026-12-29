{{-- The chosen patient, today's vital signs and the way on to billing. Also fetched on its own by the patient list. --}}
<x-patient-aside :patient="$patient" :visit="$visit" open>
    <form method="post" action="{{ route('visits.begin', $patient) }}" class="mt-4 space-y-4 border-t border-slate-200 pt-4">@csrf
        @if ($visit)<p class="flex flex-wrap items-center gap-2">Already in today's queue with token <strong>{{ $visit->token_number }}</strong> <x-badge :status="$visit->status"/></p>
        @elseif ($booking)<p><x-badge tone="teal">Booked today at {{ $booking->starts_at->format('h:i A') }}</x-badge></p>@endif
        <h3 class="font-display font-bold text-slate-900">{{ "Today's vitals" }}</h3>
        <x-vital-fields compact/>
        @unless ($visit)<div class="border-t border-slate-200 pt-4"><x-visit-reason :complaints="$complaints" :type="$booking ? $booking->type->value : ($returning ? 'follow_up' : 'new')" :complaint="$booking?->complaint ?? ''"/></div>@endunless
        <div class="flex flex-wrap items-center justify-between gap-3"><a href="{{ route('patients.show', $patient) }}#vitals" class="link">Update medical details</a><button class="btn btn-primary">Continue to billing</button></div>
    </form>
</x-patient-aside>
