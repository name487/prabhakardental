@extends('auth.shell', ['title' => 'Sign in'])
@section('form')
    <form method="post" action="{{ route('login') }}" class="space-y-4">@csrf
        <x-field name="email" label="Email" type="email" required autofocus autocomplete="username"/>
        <div x-data="{ shown: false }"><div class="mb-1 flex justify-between"><label class="label mb-0" for="f-password">Password</label><button type="button" class="link text-[13px]" @click="shown = !shown" :aria-pressed="shown" x-text="shown ? 'Hide' : 'Show'">Show</button></div>
            <input id="f-password" name="password" type="password" :type="shown ? 'text' : 'password'" class="input" required autocomplete="current-password">@error('password')<p class="mt-1 text-[13px] text-red-700">{{ $message }}</p>@enderror</div>
        <button class="btn btn-primary w-full">Sign in</button>
        <p class="hint">Forgot your password? Ask the clinic administrator to set a new one.</p>
    </form>
@endsection
