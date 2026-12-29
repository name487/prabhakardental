<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

#[Signature('clinic:create-admin {--name=} {--email=} {--reset : Set a new password for an existing account}')]
#[Description('Create the administrator account, or reset a forgotten password')]
class CreateAdmin extends Command
{
    public function handle(): int
    {
        $email = mb_strtolower($this->option('email') ?: text('Email', required: true));
        $user = User::query()->where('email', $email)->first();

        if ($this->option('reset') !== ($user !== null)) {
            $this->error($user ? 'That account exists. Add --reset to change its password.' : 'No account uses that email.');

            return self::FAILURE;
        }

        $name = $user?->name ?? ($this->option('name') ?: text('Full name', required: true));
        $secret = password('Password (at least 10 characters, letters and numbers)', required: true);
        $repeat = password('Repeat password', required: true);
        $check = Validator::make(
            ['email' => $email, 'password' => $secret, 'password_confirmation' => $repeat],
            ['email' => ['required', 'email'], 'password' => ['confirmed', Password::defaults()]],
        );
        if ($check->fails()) {
            array_map($this->error(...), $check->errors()->all());

            return self::FAILURE;
        }

        $user
            ? $user->update(['password' => $secret, 'is_active' => true, 'must_change_password' => false])
            : User::create(['name' => $name, 'email' => $email, 'password' => $secret, 'role' => Role::Admin, 'is_admin' => true, 'is_active' => true]);
        $this->info($user ? 'Password changed.' : 'Administrator created. Sign in at '.route('login'));

        return self::SUCCESS;
    }
}
