<x-layout title="Today">
    <x-page-head eyebrow="Today" :title="now()->format('l, j F')">
        <div class="segmented" role="group" aria-label="Open calendar">@foreach (['day' => 'Daily', 'week' => 'Weekly', 'month' => 'Monthly'] as $view => $label)<a href="{{ route('appointments.index', ['view' => $view]) }}" class="segment">{{ $label }}</a>@endforeach</div>
        <a href="{{ route('appointments.create') }}" class="btn btn-secondary"><x-icon name="calendar"/>Book appointment</a>
        <a href="{{ route('visits.create') }}" class="btn btn-primary"><x-icon name="plus"/>Start a visit</a>
    </x-page-head>
    <div class="mb-5 max-w-xl"><x-patient-search/></div>
    <div data-live="{{ route('doctor.dashboard') }}">@include('dashboard.doctor-live')</div>
</x-layout>
