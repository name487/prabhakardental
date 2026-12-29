<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} · {{ \App\Models\Setting::get('clinic_name') }}</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-brand-900 p-4">
<main class="w-full max-w-sm">
    <div class="mb-6 flex items-center justify-center gap-3 text-white">
        <span class="flex size-10 items-center justify-center rounded-lg bg-brand-600"><x-icon name="tooth" class="size-6"/></span>
        <span class="text-xl font-semibold">{{ \App\Models\Setting::get('clinic_name') }}</span>
    </div>
    <div class="rounded-xl bg-white p-6 shadow-2xl"><h1 class="mb-5 text-lg">{{ $title }}</h1><x-flash/>@yield('form')</div>
</main>
</body>
</html>
