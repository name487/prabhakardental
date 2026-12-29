@props(['title', 'wide' => false])
@php
    $user = auth()->user();
    $nav = [
        ['Workspace', [
            ['doctor.dashboard', 'Doctor dashboard', 'doctor.dashboard', 'doctor.dashboard', 'stethoscope'],
            ['reception.dashboard', 'Reception', 'reception.dashboard', 'reception.dashboard', 'home'],
            ['patients.manage', 'New patient', 'patients.create', 'patients.create', 'plus'],
            ['patients.view', 'Patients', 'patients.index', ['patients.index', 'patients.show', 'patients.edit', 'patients.timeline'], 'users'],
            ['appointments.manage', 'Calendar', 'appointments.index', 'appointments.*', 'calendar'],
            ['followups.manage', 'Follow-ups', 'follow-ups.index', 'follow-ups.*', 'bell'],
            ['billing.view', 'Billing', 'invoices.index', 'invoices.*', 'receipt'],
        ]],
        ['Administration', [
            ['reports.view', 'Reports', 'reports.index', 'reports.*', 'chart'],
            ['libraries.clinical', 'Libraries', ['libraries.index', 'diagnoses'], ['libraries.*', 'templates.*'], 'book'],
            ['users.manage', 'Users', 'users.index', 'users.*', 'key'],
            ['settings.manage', 'Clinic settings', 'settings.edit', ['settings.*', 'messages.*'], 'settings'],
            ['audit.view', 'Audit log', 'audit.index', 'audit.*', 'shield'],
            ['backups.manage', 'Backups', 'backups.index', 'backups.*', 'database'],
        ]],
    ];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} · {{ \App\Models\Setting::get('clinic_name') }}</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body x-data="{ menu: false }">
<div class="flex min-h-screen">
    <div x-show="menu" x-cloak @click="menu = false" class="fixed inset-0 z-30 bg-slate-900/50 lg:hidden"></div>
    <aside class="fixed inset-y-0 left-0 z-40 flex w-60 flex-col overflow-y-auto bg-brand-900 p-3 transition-transform lg:sticky lg:top-0 lg:h-screen lg:translate-x-0"
        :class="menu ? 'translate-x-0' : '-translate-x-full'">
        <a href="{{ route('home') }}" class="mb-4 flex items-center gap-3 px-2 py-2 text-white">
            @if ($logo = \App\Models\Setting::get('clinic_logo'))
                <img src="{{ $logo }}" alt="" class="size-9 rounded-lg bg-white object-contain p-0.5">
            @else
                <span class="flex size-9 items-center justify-center rounded-lg bg-brand-600"><x-icon name="tooth" class="size-5"/></span>
            @endif
            <span class="text-sm leading-tight font-semibold">{{ \App\Models\Setting::get('clinic_name') }}</span>
        </a>
        <nav class="flex-1 space-y-5" aria-label="Main">
            @foreach ($nav as [$heading, $items])
                @php($items = array_filter($items, fn ($item) => $user->can($item[0])))
                @if ($items)
                    <div>
                        <p class="mb-1 px-3 text-xs font-medium text-brand-200/70">{{ $heading }}</p>
                        @foreach ($items as [, $label, $target, $match, $icon])
                            @php($on = request()->routeIs($match))
                            <a href="{{ is_array($target) ? route(...$target) : route($target) }}" class="nav-item {{ $on ? 'nav-on' : '' }}" @if ($on) aria-current="page" @endif>
                                <x-icon :name="$icon" class="size-5 shrink-0"/>{{ $label }}
                            </a>
                        @endforeach
                    </div>
                @endif
            @endforeach
        </nav>
        <div class="mt-4 border-t border-brand-800 pt-3">
            <p class="px-3 text-sm font-medium text-white">{{ $user->name }}</p>
            <p class="px-3 text-xs text-brand-200">{{ $user->role->label() }}{{ $user->is_admin && $user->role !== \App\Enums\Role::Admin ? ' + administrator' : '' }}</p>
            <div class="mt-2 flex">
                <a href="{{ route('password.edit') }}" class="nav-item flex-1">Password</a>
                <form method="post" action="{{ route('logout') }}" class="flex-1">@csrf<button class="nav-item w-full">Sign out</button></form>
            </div>
        </div>
    </aside>

    <div class="flex min-w-0 flex-1 flex-col">
        <header class="no-print sticky top-0 z-20 flex items-center gap-3 border-b border-slate-200 bg-white px-4 py-2.5 lg:px-6">
            <button type="button" class="btn btn-secondary btn-sm lg:hidden" @click="menu = true" aria-label="Open menu"><x-icon name="menu" class="size-5"/></button>
            @can('patients.view')
                <div class="max-w-xl flex-1"><x-patient-search/></div>
            @endcan
            <div class="ml-auto flex items-center gap-3">
                <span id="live-status"></span>
                <span class="hidden text-sm text-slate-600 sm:block">{{ now()->format('D, d M Y') }}</span>
            </div>
        </header>
        <main class="w-full flex-1 p-4 lg:p-6 {{ $wide ? '' : 'mx-auto max-w-7xl' }}">
            <x-flash/>
            {{ $slot }}
        </main>
    </div>
</div>
<dialog id="idle-dialog" data-minutes="{{ \App\Models\Setting::get('session_timeout_minutes') }}" aria-labelledby="idle-title">
    <div class="p-6">
        <h2 id="idle-title">Are you still there?</h2>
        <p class="mt-2 text-sm text-slate-600">To protect patient records you will be signed out in <strong data-seconds>60</strong> seconds.</p>
        <button type="button" class="btn btn-primary mt-5" data-stay>Stay signed in</button>
    </div>
</dialog>
</body>
</html>
