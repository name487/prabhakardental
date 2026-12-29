<x-layout title="Doctor dashboard">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <h1>Doctor dashboard</h1>
        <div class="flex rounded-lg border border-slate-300 bg-white p-0.5" role="group" aria-label="Open calendar">
            @foreach (['day' => 'Daily', 'week' => 'Weekly', 'month' => 'Monthly'] as $view => $label)
                <a href="{{ route('appointments.index', ['view' => $view]) }}" class="btn btn-sm hover:bg-slate-100">{{ $label }}</a>
            @endforeach
        </div>
    </div>
    <div data-live="{{ route('doctor.dashboard') }}">@include('dashboard.doctor-live')</div>
</x-layout>
