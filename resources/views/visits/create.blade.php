<x-layout title="New visit" wide>
    <x-page-head eyebrow="New visit" :title="$patient ? $patient->name : 'Who is visiting?'"/>
    <x-visit-steps :current="1" :patient="$patient" :visit="$visit"/>
    @if (! $patient)
        <div class="rise mx-auto max-w-3xl" x-data="{ existing: null }">
            <h2 class="mb-3 text-center text-lg">Is this an existing patient?</h2>
            <div class="grid gap-3 sm:grid-cols-2">
                <button type="button" class="decision" :class="existing && 'decision-on'" :aria-pressed="existing === true" @click="existing = true; $nextTick(() => $refs.search.querySelector('input[type=search]').focus())"><span class="avatar"><x-icon name="search"/></span><span><span class="block font-semibold text-slate-900">Yes, find their file</span><span class="hint">Search by name, mobile number or patient ID</span></span></button>
                @can('patients.manage')<a class="decision" href="{{ route('patients.create', ['visit' => 1]) }}"><span class="avatar"><x-icon name="plus"/></span><span><span class="block font-semibold text-slate-900">No, register someone new</span><span class="hint">Create a file, then continue with the visit</span></span></a>@endcan
            </div>
            <div class="mt-5" x-ref="search" x-show="existing" x-cloak><x-patient-search visit/></div>
        </div>
    @else
        <div class="grid items-start gap-5 lg:grid-cols-[19rem_minmax(0,1fr)]">
            <x-patient-aside :patient="$patient" :visit="$visit"/>
            <form method="post" action="{{ route('visits.begin', $patient) }}" class="space-y-5">@csrf
                @if ($visit)
                    <p class="card flex flex-wrap items-center gap-3 p-5 text-sm">Already in today's queue with token <strong>{{ $visit->token_number }}</strong> <x-badge :status="$visit->status"/></p>
                @else
                    <section class="card"><div class="card-head"><h2>This visit</h2>@if ($booking)<x-badge tone="teal">Booked today at {{ $booking->starts_at->format('h:i A') }}</x-badge>@endif</div>
                        <div class="p-5"><x-visit-reason :complaints="$complaints" :type="$booking ? $booking->type->value : ($patient->visits()->where('status', 'completed')->exists() ? 'follow_up' : 'new')" :complaint="$booking?->complaint ?? ''"/></div></section>
                @endif
                <section class="card"><div class="card-head"><h2>Today's vital signs</h2><p class="hint">Optional. Leave blank to skip</p></div><x-vital-fields class="p-5"/></section>
                <div class="flex flex-wrap gap-2"><button class="btn btn-primary">{{ $visit ? 'Continue to billing' : 'Add to queue and continue' }}</button><a href="{{ route('visits.create') }}" class="btn btn-secondary">Choose someone else</a><a href="{{ route('patients.show', $patient) }}#vitals" class="btn btn-secondary">Update medical history</a></div>
            </form>
        </div>
    @endif
</x-layout>
