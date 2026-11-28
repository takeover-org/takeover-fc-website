<?php

namespace App\Models;

use App\Support\Access;
use Spatie\Permission\Models\Role as SpatieRole;

/**
 * A role people can be given in the panel. Created and edited by admins under
 * Administration → Roles; the four presets in Access::presets() are seeded.
 */
class Role extends SpatieRole
{
    protected $fillable = ['name', 'guard_name', 'description'];

    protected function casts(): array
    {
        return ['is_locked' => 'boolean'];
    }

    public function isAdministrator(): bool
    {
        return $this->name === Access::ADMIN_ROLE;
    }
}
