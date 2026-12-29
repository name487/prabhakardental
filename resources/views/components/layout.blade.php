@props(['title', 'wide' => false])
@php
    $user = auth()->user();
    $clinic = \App\Models\Setting::get('clinic_name');
    $doctor = \App\Models\User::clinicDoctor();
    $allowed = fn (array $items) => array_filter($items, fn ($item) => $user->can($item[0]));
    $nav = $allowed([
        [$user->can('doctor.dashboard') ? 'doctor.dashboard' : 'reception.dashboard', 'Today', 'home', ['doctor.dashboard', 'reception.dashboard']],
        ['appointments.manage', 'New visit', 'visits.create', ['visits.*', 'consultations.*', 'invoices.create']],
        ['patients.view', 'Patients', 'patients.index', 'patients.*'],
        ['appointments.manage', 'Calendar', 'appointments.index', 'appointments.*'],
        ['followups.manage', 'Follow-ups', 'follow-ups.index', 'follow-ups.*'],
        ['billing.view', 'Billing', 'invoices.index', ['invoices.index', 'invoices.show']],
        ['libraries.clinical', 'Catalog', ['libraries.index', 'medicines'], ['libraries.*', 'templates.*']],
        ['reports.view', 'Reports', 'reports.index', 'reports.*'],
    ]);
    $more = $allowed([
        ['users.manage', 'Users', 'users.index', 'users.*', 'key'],
        ['settings.manage', 'Clinic settings', 'settings.edit', ['settings.*', 'messages.*'], 'settings'],
        ['audit.view', 'Audit log', 'audit.index', 'audit.*', 'shield'],
        ['backups.manage', 'Backups', 'backups.index', 'backups.*', 'database'],
    ]);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} · {{ $clinic }}</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<header class="sticky top-0 z-30 border-b border-slate-200 bg-white">
    <div class="mx-auto flex flex-wrap items-center gap-x-4 px-4 lg:flex-nowrap {{ $wide ? 'max-w-[88rem]' : 'max-w-[75rem]' }}">
        <a href="{{ route('home') }}" class="flex min-w-0 items-center gap-3 py-2.5">
            @if ($logo = \App\Models\Setting::get('clinic_logo'))
                <img src="{{ $logo }}" alt="" class="size-9 shrink-0 rounded-lg bg-[#fff] object-contain p-0.5">
            @else
                <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-brand-600 text-white"><x-icon name="tooth" class="size-5"/></span>
            @endif
            <span class="min-w-0 leading-tight"><span class="block truncate font-display text-[1.08rem] font-bold text-slate-900">{{ $clinic }}</span>@if ($doctor)<span class="block truncate text-xs text-slate-500">{{ collect([$doctor->name, $doctor->qualifications])->filter()->implode(' · ') }}</span>@endif</span>
        </a>
        <nav class="order-last -mx-1 flex w-full gap-0.5 overflow-x-auto pb-2 lg:order-none lg:mx-0 lg:ml-auto lg:w-auto lg:pb-0" aria-label="Main">
            @foreach ($nav as [, $label, $target, $match])
                @php($on = request()->routeIs('patients.create') && request()->boolean('visit') ? $target === 'visits.create' : request()->routeIs($match))
                <a href="{{ is_array($target) ? route(...$target) : route($target) }}" class="nav-item {{ $on ? 'nav-on' : '' }}" @if ($on) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
        <div class="ml-auto flex shrink-0 items-center gap-2 lg:ml-0">
            <span id="live-status" class="flex items-center gap-1.5 text-xs whitespace-nowrap text-slate-500" role="status"></span>
            <form method="post" action="{{ route('logout') }}" class="hidden xl:block">@csrf<button class="nav-item px-2 text-[13px] font-semibold">Sign out</button></form>
            <div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false">
                <button type="button" class="avatar hover:bg-brand-200" @click="open = !open" :aria-expanded="open" aria-label="Account menu for {{ $user->name }}">{{ collect(explode(' ', str_replace('Dr. ', '', $user->name)))->filter()->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('') }}</button>
                <div x-show="open" x-cloak class="rise absolute top-full right-0 z-50 mt-2 w-60 rounded-xl border border-slate-200 bg-white p-1.5 shadow-xl">
                    <div class="px-3 py-2"><p class="text-sm font-semibold text-slate-900">{{ $user->name }}</p><p class="text-xs text-slate-500">{{ $user->role->label() }}{{ $user->is_admin && $user->role !== \App\Enums\Role::Admin ? ' + administrator' : '' }}</p></div>
                    <div class="border-t border-slate-100 pt-1.5">
                        @foreach ($more as [, $label, $target, $match, $icon])<a href="{{ route($target) }}" class="menu-item {{ request()->routeIs($match) ? 'nav-on' : '' }}"><x-icon :name="$icon" class="size-4.5"/>{{ $label }}</a>@endforeach
                        <a href="{{ route('password.edit') }}" class="menu-item">Change password</a>
                        <form method="post" action="{{ route('logout') }}">@csrf<button class="menu-item">Sign out</button></form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>
<main class="mx-auto w-full px-4 py-5 lg:py-6 {{ $wide ? 'max-w-[88rem]' : 'max-w-[75rem]' }}">
    <x-flash/>
    {{ $slot }}
</main>
<dialog id="idle-dialog" data-minutes="{{ \App\Models\Setting::get('session_timeout_minutes') }}" aria-labelledby="idle-title">
    <div class="p-6">
        <h2 id="idle-title">Are you still there?</h2>
        <p class="mt-2 text-sm text-slate-600">To protect patient records you will be signed out in <strong data-seconds>60</strong> seconds.</p>
        <button type="button" class="btn btn-primary mt-5" data-stay>Stay signed in</button>
    </div>
</dialog>
</body>
</html>
