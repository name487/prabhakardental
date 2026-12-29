<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        $email = mb_strtolower($credentials['email']);
        $keys = ['login:'.sha1($email.'|'.$request->ip()) => 5, 'login-account:'.sha1($email) => 20];

        foreach ($keys as $key => $limit) {
            if (RateLimiter::tooManyAttempts($key, $limit)) {
                throw ValidationException::withMessages(['email' => 'Too many attempts. Try again in '.ceil(RateLimiter::availableIn($key) / 60).' minute(s).']);
            }
        }

        if (! Auth::attempt(['email' => $email, 'password' => $credentials['password'], 'is_active' => true])) {
            foreach (array_keys($keys) as $key) {
                RateLimiter::hit($key, 300);
            }
            AuditLog::record('login_failed', 'Failed sign-in for '.mb_substr($email, 0, 200));
            throw ValidationException::withMessages(['email' => 'The email or password is incorrect.']);
        }

        array_map(RateLimiter::clear(...), array_keys($keys));
        $request->session()->regenerate();
        $request->session()->put('last_activity_at', now()->timestamp);
        $request->user()->forceFill(['last_login_at' => now()])->save();
        AuditLog::record('login', 'Signed in', $request->user());

        return redirect()->intended(route('home'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        AuditLog::record('logout', 'Signed out', $request->user());
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function editPassword(): View
    {
        return view('auth.password');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:current_password', Password::defaults()],
        ]);
        $request->user()->update(['password' => $data['password'], 'must_change_password' => false]);
        Auth::login($request->user());
        $request->session()->regenerate();

        return redirect()->route('home')->with('status', 'Password changed.');
    }
}
