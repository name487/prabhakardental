<x-layout title="Today">
    <x-page-head eyebrow="Today" :title="now()->format('l, j F')">
        <a href="{{ route('appointments.create') }}" class="btn btn-secondary">Book appointment</a>
        <a href="{{ route('visits.create') }}" class="btn btn-primary">Start a visit</a>
    </x-page-head>
    <div data-live="{{ route('doctor.dashboard') }}">@include('dashboard.doctor-live')</div>
</x-layout>
