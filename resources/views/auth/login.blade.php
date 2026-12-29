@extends('auth.shell', ['title' => 'Sign in'])
@section('form')
    <form method="post" action="{{ route('login') }}" class="space-y-4">@csrf
        <x-field name="email" label="Email" type="email" required autofocus autocomplete="username"/>
        <x-field name="password" label="Password" type="password" required autocomplete="current-password"/>
        <button class="btn btn-primary w-full">Sign in</button>
        <p class="hint">Forgot your password? Ask the clinic administrator to set a new one.</p>
    </form>
@endsection
