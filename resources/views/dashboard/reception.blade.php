<x-layout title="Reception">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <h1>Reception</h1>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('patients.create') }}" class="btn btn-primary"><x-icon name="plus"/>New patient</a>
            <a href="{{ route('appointments.create') }}" class="btn btn-secondary"><x-icon name="calendar"/>Book appointment</a>
            <a href="{{ route('invoices.index') }}" class="btn btn-secondary"><x-icon name="receipt"/>Billing</a>
            <a href="{{ route('follow-ups.index') }}" class="btn btn-secondary"><x-icon name="bell"/>Follow-ups</a>
        </div>
    </div>
    <div data-live="{{ route('reception.dashboard') }}">@include('dashboard.reception-live')</div>
</x-layout>
