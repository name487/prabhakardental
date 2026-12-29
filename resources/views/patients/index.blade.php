<x-layout title="Patients">
    <x-page-head eyebrow="Records" :title="$archived ? 'Archived patients' : 'Patients'">
        @can('patients.manage')<a href="{{ route('patients.create') }}" class="btn btn-primary"><x-icon name="plus"/>Register new patient</a>@endcan
    </x-page-head>
    <form class="mb-4 flex flex-wrap items-center gap-2" method="get">
        <div class="relative min-w-64 flex-1"><x-icon name="search" class="pointer-events-none absolute top-2.5 left-3 size-5 text-slate-400"/><input type="search" name="q" value="{{ request('q') }}" class="input pl-10" placeholder="Search name, mobile or patient ID" aria-label="Filter patients"></div>
        <button class="btn btn-secondary">Search</button>
        <label class="tick"><input type="checkbox" name="archived" value="1" @checked($archived) data-submit>Archived</label>
    </form>
    <p class="hint mb-2">{{ $patients->total() }} {{ Str::plural(request('q') ? 'match' : 'patient', $patients->total()) }}</p>
    <section class="card">
        @if ($patients->isEmpty())
            <x-empty>{{ request('q') ? 'No patient matches that search.' : 'No patients yet.' }}</x-empty>
        @else
            <div class="overflow-x-auto"><table class="table">
                <thead><tr><th>Patient</th><th>Mobile</th><th>Age / gender</th><th>Alerts</th><th>Last visit</th><th><span class="sr-only">Open</span></th></tr></thead>
                <tbody>@foreach ($patients as $patient)
                    @php($allergies = $patient->latestHistory?->allergyNames()->count() ?? 0)@php($conditions = $patient->latestHistory?->conditionNames()->count() ?? 0)@php($sensitivities = count($patient->latestHistory?->sensitivityNames() ?? []))
                    <tr class="hover:bg-slate-50"><td><a class="flex items-center gap-3" href="{{ route('patients.show', $patient) }}"><span class="avatar" aria-hidden="true">{{ $patient->initials() }}</span><span><span class="block font-semibold text-slate-900">{{ $patient->name }}</span><span class="code text-slate-500">{{ $patient->patient_code }}</span></span></a></td>
                        <td class="tabular-nums">{{ $patient->mobile }}</td><td>{{ $patient->ageGender() }}</td>
                        <td><div class="flex gap-1.5">@if ($allergies)<x-badge tone="red">{{ $allergies }} {{ Str::plural('allergy', $allergies) }}</x-badge>@endif @if ($conditions)<x-badge tone="amber">{{ $conditions }} {{ Str::plural('condition', $conditions) }}</x-badge>@endif @if ($sensitivities)<x-badge tone="teal">Sensitive teeth</x-badge>@endif</div></td>
                        <td>{{ $patient->visits_max_visit_date ? \Illuminate\Support\Carbon::parse($patient->visits_max_visit_date)->format('d M Y') : '–' }}</td>
                        <td class="text-right text-slate-400" aria-hidden="true">›</td></tr>
                @endforeach</tbody>
            </table></div>
            @if ($patients->hasPages())<div class="border-t border-slate-100 px-5 py-3">{{ $patients->links() }}</div>@endif
        @endif
    </section>
</x-layout>
