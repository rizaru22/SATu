<?php

namespace App\Models;

use App\Enums\RecordStatus;
use App\Enums\RoleName;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

#[Fillable(['school_id', 'name', 'email', 'password', 'status'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'status' => RecordStatus::class,
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class)->withTimestamps();
    }

    public function isActive(): bool
    {
        return $this->status === RecordStatus::Active;
    }

    public function hasRole(RoleName|string $role): bool
    {
        $roleValue = $role instanceof RoleName ? $role->value : $role;

        if ($this->relationLoaded('roles')) {
            return $this->roles->contains('name', $roleValue);
        }

        return $this->roles()->where('name', $roleValue)->exists();
    }

    public function hasAnyRole(RoleName|string ...$roles): bool
    {
        foreach ($roles as $role) {
            $roleValue = $role instanceof RoleName ? $role->value : $role;

            if ($this->hasRole($roleValue)
                || ($roleValue === RoleName::Admin->value && $this->isSuperAdmin())) {
                return true;
            }
        }

        return false;
    }

    public function hasPermission(string $permissionName): bool
    {
        return $this->isSuperAdmin() || $this->roles()
            ->whereHas('permissions', fn ($query) => $query->where('name', $permissionName))
            ->exists();
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(RoleName::SuperAdmin);
    }

    public function isAdmin(): bool
    {
        return $this->hasAnyRole(RoleName::Admin, RoleName::SuperAdmin);
    }

    public function isTeacher(): bool
    {
        return $this->hasRole(RoleName::Teacher);
    }

    public function isProctor(): bool
    {
        return $this->hasRole(RoleName::Proctor);
    }

    public function initials(): string
    {
        $initials = Str::initials($this->name, true);

        return Str::length($initials) > 1
            ? Str::substr($initials, 0, 1).Str::substr($initials, -1)
            : $initials;
    }
}
