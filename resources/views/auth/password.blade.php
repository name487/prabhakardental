@extends('auth.shell', ['title' => 'Change password'])
@section('form')
    @if (auth()->user()->must_change_password)<p class="mb-4 text-sm text-slate-600">Choose your own password before you continue.</p>@endif
    <form method="post" action="{{ route('password.update') }}" class="space-y-4">@csrf @method('put')
        <x-field name="current_password" label="Current password" type="password" required autocomplete="current-password"/>
        <x-field name="password" label="New password" type="password" required autocomplete="new-password" hint="At least 10 characters, with letters and numbers"/>
        <x-field name="password_confirmation" label="Repeat new password" type="password" required autocomplete="new-password"/>
        <button class="btn btn-primary w-full">Change password</button>
    </form>
    <div class="mt-4 flex justify-between text-sm">
        @unless (auth()->user()->must_change_password)<a class="link" href="{{ route('home') }}">Back</a>@endunless
        <form method="post" action="{{ route('logout') }}">@csrf<button class="link">Sign out</button></form>
    </div>
@endsection
