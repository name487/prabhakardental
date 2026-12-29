<x-layout title="Patients">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <h1>{{ $archived ? 'Archived patients' : 'Patients' }}</h1>
        @can('patients.manage')<a href="{{ route('patients.create') }}" class="btn btn-primary"><x-icon name="plus"/>New patient</a>@endcan
    </div>
    <section class="card">
        <form class="card-head" method="get">
            <div class="flex flex-1 gap-2"><input type="search" name="q" value="{{ request('q') }}" class="input max-w-sm" placeholder="Name, mobile or patient ID" aria-label="Filter patients"><button class="btn btn-secondary">Search</button></div>
            <label class="tick"><input type="checkbox" name="archived" value="1" @checked($archived) data-submit>Archived</label>
        </form>
        @if ($patients->isEmpty())
            <x-empty>{{ request('q') ? 'No patient matches that search.' : 'No patients yet.' }}</x-empty>
        @else
            <div class="overflow-x-auto"><table class="table">
                <thead><tr><th>Patient ID</th><th>Name</th><th>Age / gender</th><th>Mobile</th><th>Registered</th><th>Last visit</th></tr></thead>
                <tbody>@foreach ($patients as $patient)
                    <tr><td class="tabular-nums">{{ $patient->patient_code }}</td><td><a class="link" href="{{ route('patients.show', $patient) }}">{{ $patient->name }}</a></td><td>{{ $patient->ageGender() }}</td><td class="tabular-nums">{{ $patient->mobile }}</td><td>{{ $patient->registered_on->format('d M Y') }}</td><td>{{ $patient->visits_max_visit_date ? \Illuminate\Support\Carbon::parse($patient->visits_max_visit_date)->format('d M Y') : '–' }}</td></tr>
                @endforeach</tbody>
            </table></div>
            @if ($patients->hasPages())<div class="border-t border-slate-100 px-5 py-3">{{ $patients->links() }}</div>@endif
        @endif
    </section>
</x-layout>
