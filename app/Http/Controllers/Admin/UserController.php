<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        return view('admin.users', ['users' => User::query()->orderByDesc('is_active')->orderBy('name')->get(), 'roles' => Role::cases()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request, null);
        $this->ensureSingleDoctor($data, null);
        User::create([...$data, 'must_change_password' => true]);

        return back()->with('status', 'User added. They must choose their own password when they first sign in.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $this->validated($request, $user);
        $this->ensureSingleDoctor($data, $user);
        $this->ensureAdministratorRemains($data, $user);
        if (empty($data['password'])) {
            unset($data['password']);
        } else {
            $data['must_change_password'] = ! $user->is($request->user());
        }
        $user->update($data);

        return back()->with('status', 'User saved.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?User $user): array
    {
        $request->merge(['is_admin' => $request->boolean('is_admin'), 'is_active' => $request->boolean('is_active'), 'email' => mb_strtolower((string) $request->input('email'))]);

        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users')->ignore($user?->id)],
            'password' => [$user ? 'nullable' : 'required', Password::defaults()],
            'role' => ['required', Rule::enum(Role::class)],
            'is_admin' => ['boolean'], 'is_active' => ['boolean'],
            'phone' => ['nullable', 'string', 'max:20'],
            'qualifications' => ['nullable', 'string', 'max:200'],
            'registration_number' => ['nullable', 'string', 'max:100'],
        ]);
    }

    /** @param array<string, mixed> $data */
    private function ensureSingleDoctor(array $data, ?User $user): void
    {
        if ($data['role'] === Role::Doctor->value && $data['is_active']
            && User::query()->where('role', Role::Doctor)->where('is_active', true)->when($user, fn ($q) => $q->whereKeyNot($user->id))->exists()) {
            throw ValidationException::withMessages(['role' => 'This clinic is set up for one doctor. Switch off the current doctor account first.']);
        }
    }

    /** @param array<string, mixed> $data */
    private function ensureAdministratorRemains(array $data, User $user): void
    {
        $stays = $data['is_active'] && ($data['role'] === Role::Admin->value || $data['is_admin']);
        $another = User::query()->whereKeyNot($user->id)->where('is_active', true)->where(fn ($q) => $q->where('role', Role::Admin)->orWhere('is_admin', true))->exists();
        if (! $stays && ! $another) {
            throw ValidationException::withMessages(['role' => 'At least one active administrator is needed.']);
        }
    }
}
