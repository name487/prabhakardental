<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\Role;
use App\Models\Concerns\Auditable;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'is_admin', 'is_active', 'must_change_password', 'phone', 'qualifications', 'registration_number'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use Auditable, HasFactory, Notifiable;

    protected $attributes = ['is_admin' => false, 'is_active' => true, 'must_change_password' => false];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'is_admin' => 'boolean',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function hasAbility(string $ability): bool
    {
        if ($ability === 'prescriptions.print') {
            return $this->hasAbility('clinical.view')
                || ($this->is_active && $this->role === Role::Receptionist && Setting::bool('reception_can_print_prescriptions'));
        }

        return $this->is_active && (in_array($ability, $this->role->abilities(), true)
            || ($this->is_admin && in_array($ability, Role::Admin->abilities(), true)));
    }

    public function isAdministrator(): bool
    {
        return $this->role === Role::Admin || $this->is_admin;
    }

    /** The clinic's single practising dentist. */
    public static function clinicDoctor(): ?self
    {
        return self::query()->where('role', Role::Doctor)->where('is_active', true)->oldest('id')->first();
    }
}
