<?php

namespace App\Models;

use App\Support\Access;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

/**
 * Admin panel user.
 *
 * What a person may do comes from their roles (Administration → Roles), each a
 * set of the permissions in App\Support\Access. Nobody is ever deleted: an
 * account is switched off and keeps its history.
 *
 * The legacy users.role column is no longer read; Access::sync() used it once
 * to give existing accounts their role.
 */
#[Fillable(['name', 'email', 'password', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    /** Deactivated accounts keep their history but cannot sign in. */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_active && $this->roles()->exists();
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(Access::ADMIN_ROLE);
    }
}
