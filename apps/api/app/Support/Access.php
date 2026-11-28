<?php

namespace App\Support;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * The one registry of what can be permitted in the panel.
 *
 * The navigation, every resource's can*() checks, the role editor's tick
 * boxes and the tests all read this list, so a section cannot exist without a
 * permission, and a permission cannot exist without a screen.
 */
class Access
{
    public const ADMIN_ROLE = 'Administrator';

    public const ACTION_LABELS = [
        'view' => 'View',
        'create' => 'Add',
        'edit' => 'Edit',
        'delete' => 'Delete',
    ];

    /**
     * section key => [label, group, actions].
     *
     * @var array<string, array{0: string, 1: string, 2: array<int, string>}>
     */
    public const SECTIONS = [
        'players' => ['Players', 'Football', ['view', 'create', 'edit', 'delete']],
        'staff' => ['Staff', 'Football', ['view', 'create', 'edit', 'delete']],
        'teams' => ['Teams', 'Football', ['view', 'create', 'edit', 'delete']],
        'fixtures' => ['Fixtures and results', 'Football', ['view', 'create', 'edit', 'delete']],
        'articles' => ['News articles', 'Newsroom', ['view', 'create', 'edit', 'delete']],
        'albums' => ['Photo albums', 'Media', ['view', 'create', 'edit', 'delete']],
        'videos' => ['Videos', 'Media', ['view', 'create', 'edit', 'delete']],
        'partners' => ['Partners', 'The Club', ['view', 'create', 'edit', 'delete']],
        'pages' => ['Website pages', 'The Club', ['view', 'edit']],
        'enquiries' => ['Enquiries', 'Administration', ['view', 'edit']],
        'settings' => ['Site settings', 'Administration', ['view', 'edit']],
        'users' => ['Panel users', 'Administration', ['view', 'create', 'edit']],
        'roles' => ['Roles and permissions', 'Administration', ['view', 'create', 'edit', 'delete']],
    ];

    /** Content a newsroom-only role works on. */
    private const MEDIA_SECTIONS = ['articles', 'albums', 'videos'];

    /** Sections only administrators should touch by default. */
    private const ADMIN_SECTIONS = ['users', 'roles'];

    public static function permission(string $section, string $action): string
    {
        return "{$section}.{$action}";
    }

    /** @return array<int, string> every permission name */
    public static function all(): array
    {
        return collect(self::SECTIONS)
            ->flatMap(fn (array $s, string $key) => array_map(fn ($a) => self::permission($key, $a), $s[2]))
            ->values()
            ->all();
    }

    /** @return array<string, string> permission name => "Add" for one section */
    public static function options(string $section): array
    {
        return collect(self::SECTIONS[$section][2])
            ->mapWithKeys(fn (string $a) => [self::permission($section, $a) => self::ACTION_LABELS[$a]])
            ->all();
    }

    /**
     * The four roles the club started with, as editable presets.
     *
     * @return array<string, array{description: string, permissions: array<int, string>}>
     */
    public static function presets(): array
    {
        $views = collect(self::SECTIONS)->keys()
            ->reject(fn ($s) => in_array($s, self::ADMIN_SECTIONS, true))
            ->map(fn ($s) => self::permission($s, 'view'));

        $content = collect(self::SECTIONS)
            ->reject(fn ($s, $key) => in_array($key, self::ADMIN_SECTIONS, true))
            ->flatMap(fn (array $s, string $key) => array_map(fn ($a) => self::permission($key, $a), $s[2]));

        $media = collect(self::MEDIA_SECTIONS)
            ->flatMap(fn ($s) => array_map(fn ($a) => self::permission($s, $a), self::SECTIONS[$s][2]));

        return [
            self::ADMIN_ROLE => [
                'description' => 'Everything, including people and permissions. Cannot be restricted.',
                'permissions' => self::all(),
            ],
            'Editor' => [
                'description' => 'Writes and publishes all club content and settings. Cannot manage people.',
                'permissions' => $content->values()->all(),
            ],
            'Media' => [
                'description' => 'Runs news, photos and video. Can see everything else.',
                'permissions' => $views->merge($media)->unique()->values()->all(),
            ],
            'Viewer' => [
                'description' => 'Can look at everything in the panel and change nothing.',
                'permissions' => $views->values()->all(),
            ],
        ];
    }

    /**
     * Idempotent. Creates any missing permission and preset role, keeps the
     * Administrator role complete, and gives every user who has no role yet
     * the role their legacy users.role column named. A preset an admin has
     * since edited is never overwritten.
     */
    public static function sync(): void
    {
        DB::transaction(function () {
            foreach (self::all() as $name) {
                Permission::findOrCreate($name, 'web');
            }

            foreach (self::presets() as $name => $preset) {
                $role = Role::where('name', $name)->where('guard_name', 'web')->first();

                if (! $role) {
                    $role = Role::create(['name' => $name, 'guard_name' => 'web', 'description' => $preset['description']]);
                    $role->syncPermissions($preset['permissions']);
                }

                if ($name === self::ADMIN_ROLE) {
                    $role->forceFill(['is_locked' => true])->save();
                    $role->syncPermissions(self::all());
                }
            }

            $legacy = ['admin' => self::ADMIN_ROLE, 'editor' => 'Editor', 'media' => 'Media', 'viewer' => 'Viewer'];

            User::query()->whereDoesntHave('roles')->each(function (User $user) use ($legacy) {
                $user->assignRole($legacy[$user->getAttribute('role')] ?? 'Viewer');
            });
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /** Active administrators, for the "never lock everyone out" rule. */
    public static function activeAdminCount(): int
    {
        return User::role(self::ADMIN_ROLE)->where('is_active', true)->count();
    }

    /**
     * Whether $actor may hand out $role. Nobody can grant more than they hold:
     * the Administrator role only by an administrator, any other role only by
     * someone who already has every one of its permissions.
     */
    public static function canGrant(?User $actor, Role $role): bool
    {
        if (! $actor) {
            return false;
        }
        if ($actor->isAdmin()) {
            return true;
        }
        if ($role->isAdministrator()) {
            return false;
        }

        $mine = $actor->getAllPermissions()->pluck('name');

        return $role->permissions->pluck('name')->diff($mine)->isEmpty();
    }

    /**
     * Refuses a set of role ids containing one the actor may not grant.
     *
     * @param  array<int, int|string>  $roleIds
     */
    public static function grantableOrFail(?User $actor, array $roleIds): void
    {
        $roles = Role::with('permissions')->whereIn('id', $roleIds)->get();

        foreach ($roles as $role) {
            abort_unless(self::canGrant($actor, $role), 403, "You cannot give the {$role->name} role.");
        }
    }
}
