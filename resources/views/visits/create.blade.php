<x-layout title="New visit" :wide="(bool) $patient">
    <x-page-head eyebrow="Patient visit" :title="$patient ? $patient->name : 'New visit'"/>
    <x-visit-steps :current="1" :patient="$patient" :visit="$visit"/>
    @if (! $patient)
        <section class="card rise p-5">
            <h2>Is this an existing patient?</h2>
            <p class="hint mt-1">A patient ID is created only for new patients. Returning patients keep their ID and all past records.</p>
            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                <a class="decision decision-on" href="{{ route('visits.create') }}" aria-current="true"><span class="font-display text-[1.05rem] font-bold text-slate-900">Yes, existing patient</span><span class="hint">Find by ID, name or mobile</span></a>
                @can('patients.manage')<a class="decision" href="{{ route('patients.create', ['visit' => 1]) }}"><span class="font-display text-[1.05rem] font-bold text-slate-900">No, new patient</span><span class="hint">Register and get an ID</span></a>@endcan
            </div>
            <div class="mt-4 grid items-start gap-5 lg:grid-cols-[21.25rem_minmax(0,1fr)]">
                <div>
                    <form method="get" data-filter="visit-patients"><label class="label" for="visit-search">Search patients</label><input id="visit-search" type="search" name="q" value="{{ request('q') }}" class="input" placeholder="ID, name or mobile" autocomplete="off"></form>
                    <div id="visit-patients" class="mt-3 flex max-h-[25rem] flex-col gap-1.5 overflow-y-auto">
                        @forelse ($recent as $person)
                            <a class="pick" href="{{ route('visits.create', ['patient' => $person->id]) }}" data-preview="{{ route('patients.summary', $person) }}"><span class="avatar" aria-hidden="true">{{ $person->initials() }}</span><span class="min-w-0"><span class="block truncate font-semibold text-slate-900">{{ $person->name }}</span><span class="block text-[13px] text-slate-500"><span class="code">{{ $person->patient_code }}</span> · {{ $person->phoneLabel() }}</span></span></a>
                        @empty <x-empty>{{ request('q') ? 'No patient matches that search.' : 'No patients yet.' }}</x-empty> @endforelse
                    </div>
                </div>
                <div id="visit-preview" aria-live="polite"><x-empty>Select a patient to load their previous records.</x-empty></div>
            </div>
        </section>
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
