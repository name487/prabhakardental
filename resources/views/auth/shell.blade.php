<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="color-scheme" content="light dark"><meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} · {{ \App\Models\Setting::get('clinic_name') }}</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center p-4" style="background-image: radial-gradient(60rem 30rem at 50% -8rem, var(--color-brand-100), transparent)">
@php($doctor = \App\Models\User::clinicDoctor())
<main class="w-full max-w-sm">
    <div class="card p-7">
        <div class="mb-6 flex items-center gap-3 border-b border-slate-100 pb-5">
            <span class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-brand-600 text-white"><x-icon name="tooth" class="size-6"/></span>
            <span class="leading-tight"><span class="block font-display text-lg font-semibold text-slate-900">{{ \App\Models\Setting::get('clinic_name') }}</span>@if ($doctor)<span class="block text-xs text-slate-500">{{ collect([$doctor->name, $doctor->qualifications])->filter()->implode(' · ') }}</span>@endif</span>
        </div>
        <h1 class="mb-5 text-2xl">{{ $title }}</h1><x-flash/>@yield('form')
    </div>
    <p class="mt-4 text-center text-xs text-slate-500">Patient records are private to this clinic.</p>
</main>
</body>
</html>
