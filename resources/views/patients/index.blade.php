<x-layout title="Patients">
    <x-page-head eyebrow="Records" :title="$archived ? 'Archived patients' : 'Patients'" :count="$patients->total().' '.Str::plural('patient', $patients->total())">
        <a href="{{ request()->fullUrl() }}" class="btn btn-secondary"><x-icon name="refresh" class="size-4"/>Refresh</a>
        @can('patients.manage')<a href="{{ route('patients.create') }}" class="btn btn-primary"><x-icon name="plus" class="size-4"/>Register new patient</a>@endcan
    </x-page-head>
    <form class="mb-4 flex flex-wrap items-center gap-3" method="get" data-filter="patient-results">
        <div class="relative w-full max-w-[30rem]"><x-icon name="search" class="pointer-events-none absolute top-3.5 left-3.5 size-4 text-slate-400"/><input type="search" name="q" value="{{ request('q') }}" class="input pl-10" placeholder="Search by patient code, name or mobile" aria-label="Filter patients" autocomplete="off"></div>
        <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="archived" value="1" class="size-4 accent-brand-600" @checked($archived) data-submit>Show archived</label>
    </form>
    <section class="card" id="patient-results">
        @if ($patients->isEmpty())
            <x-empty>{{ request('q') ? 'No patient matches that search.' : 'No patients yet.' }}</x-empty>
        @else
            <div class="overflow-x-auto"><table class="table">
                <thead><tr><th>Patient</th><th>Mobile</th><th>Last visit</th><th>Alerts</th><th><span class="sr-only">Open</span></th></tr></thead>
                <tbody>@foreach ($patients as $patient)
                    @php($allergies = $patient->latestHistory?->allergyNames()->count() ?? 0)@php($conditions = $patient->latestHistory?->conditionNames()->count() ?? 0)@php($sensitivities = count($patient->latestHistory?->sensitivityNames() ?? []))
                    <tr class="row-link"><td><a class="flex items-center gap-3" href="{{ route('patients.show', $patient) }}"><span class="avatar" aria-hidden="true">{{ $patient->initials() }}</span><span><span class="block font-semibold text-slate-900">{{ $patient->name }}</span><span class="text-[13px] text-slate-500"><span class="code">{{ $patient->patient_code }}</span> · {{ $patient->ageGender() }}</span></span></a></td>
                        <td class="tabular-nums">{{ $patient->phoneLabel() }}</td><td class="whitespace-nowrap">{{ $patient->visits_max_visit_date ? \Illuminate\Support\Carbon::parse($patient->visits_max_visit_date)->format('d M Y') : '–' }}</td>
                        <td><div class="flex max-w-56 flex-wrap gap-1.5">@if ($allergies)<x-badge tone="red">{{ $allergies }} {{ Str::plural('allergy', $allergies) }}</x-badge>@endif @if ($conditions)<x-badge tone="amber">{{ $conditions }} {{ Str::plural('condition', $conditions) }}</x-badge>@endif @if ($sensitivities)<x-badge tone="teal">{{ $sensitivities }} {{ Str::plural('sensitivity', $sensitivities) }}</x-badge>@endif</div></td>
                        <td class="text-right text-slate-400" aria-hidden="true">›</td></tr>
                @endforeach</tbody>
            </table></div>
            <x-pager :items="$patients"/>
        @endif
    </section>
</x-layout>
