<x-layout title="Today">
    <x-page-head eyebrow="Today" :title="now()->format('l, j F')">
        <a href="{{ route('patients.create') }}" class="btn btn-secondary">New patient</a>
        <a href="{{ route('appointments.create') }}" class="btn btn-secondary">Book appointment</a>
        <a href="{{ route('visits.create') }}" class="btn btn-primary">Start a visit</a>
    </x-page-head>
    <div class="mb-5 max-w-xl"><x-patient-search/></div>
    <div data-live="{{ route('reception.dashboard') }}">@include('dashboard.reception-live')</div>
</x-layout>
