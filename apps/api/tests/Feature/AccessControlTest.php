<?php

namespace Tests\Feature;

use App\Filament\Resources\Players\PlayerResource;
use App\Filament\Resources\Roles\Pages\CreateRole;
use App\Filament\Resources\Roles\RoleResource;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\UserResource;
use App\Models\Role;
use App\Models\User;
use App\Support\Access;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Custom roles and the rules that keep them safe: the checks are made on the
 * server, nobody can hand out more than they hold, and the club can never be
 * left without an administrator.
 */
class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    private function customRole(string $name, array $permissions): Role
    {
        $role = Role::create(['name' => $name, 'guard_name' => 'web']);

        return $role->syncPermissions($permissions);
    }

    public function test_the_four_presets_exist_and_administrator_holds_everything(): void
    {
        $this->assertEqualsCanonicalizing(
            ['Administrator', 'Editor', 'Media', 'Viewer'],
            Role::pluck('name')->all(),
        );
        $this->assertCount(count(Access::all()), Role::findByName('Administrator')->permissions);
        $this->assertTrue(Role::findByName('Administrator')->is_locked);
    }

    public function test_an_admin_builds_a_custom_role_and_it_is_enforced(): void
    {
        $this->actingAs($this->userWithRole('Administrator'));

        Livewire::test(CreateRole::class)
            ->fillForm([
                'name' => 'Academy coach',
                'description' => 'Keeps the academy squad up to date',
                'perm_players' => ['players.view', 'players.edit'],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $coach = $this->userWithRole('Academy coach');
        $this->actingAs($coach);

        $this->assertTrue(PlayerResource::canViewAny());
        $this->assertFalse(PlayerResource::canCreate());
        $this->get('/admin/players')->assertOk();
        $this->get('/admin/players/create')->assertForbidden();
        $this->get('/admin/articles')->assertForbidden();
    }

    public function test_a_viewer_is_refused_on_the_server_not_just_in_the_menu(): void
    {
        $this->actingAs($this->userWithRole('Viewer'));

        $this->get('/admin/players')->assertOk();
        $this->get('/admin/players/create')->assertForbidden();
        $this->get('/admin/users')->assertForbidden();
        $this->get('/admin/roles')->assertForbidden();
    }

    public function test_an_account_with_no_role_cannot_enter_the_panel(): void
    {
        $user = User::create(['name' => 'No role', 'email' => 'none@example.test', 'password' => 'a-long-test-password', 'is_active' => true]);

        $this->actingAs($user)->get('/admin')->assertForbidden();
    }

    public function test_a_people_manager_cannot_make_themselves_an_administrator(): void
    {
        $this->customRole('People manager', ['users.view', 'users.create', 'users.edit']);
        $manager = $this->userWithRole('People manager');
        $admin = $this->userWithRole('Administrator');
        $this->actingAs($manager);

        $this->assertFalse(Access::canGrant($manager, Role::findByName('Administrator')));
        $this->assertFalse(Access::canGrant($manager, Role::findByName('Editor')), 'Editor holds permissions the manager lacks');
        $this->assertFalse(UserResource::canEdit($admin), 'Only an administrator edits an administrator');

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Sneaky',
                'email' => 'sneaky@example.test',
                'password' => 'a-long-test-password',
                'roles' => [Role::findByName('Administrator')->id],
                'is_active' => true,
            ])
            ->call('create');

        $this->assertDatabaseMissing('users', ['email' => 'sneaky@example.test']);
    }

    public function test_nobody_can_tick_a_permission_they_do_not_hold(): void
    {
        $this->customRole('Role keeper', ['roles.view', 'roles.create', 'players.view']);
        $this->actingAs($this->userWithRole('Role keeper'));

        Livewire::test(CreateRole::class)
            ->fillForm(['name' => 'Escalated', 'perm_users' => ['users.edit']])
            ->call('create');

        $this->assertNull(Role::where('name', 'Escalated')->first()?->permissions->firstWhere('name', 'users.edit'));
    }

    public function test_the_last_active_administrator_cannot_be_switched_off(): void
    {
        $admin = $this->userWithRole('Administrator');
        $this->actingAs($admin);

        Livewire::test(EditUser::class, ['record' => $admin->getRouteKey()])
            ->fillForm(['is_active' => false])
            ->call('save')
            ->assertNotified('Nothing was saved');

        $this->assertTrue($admin->fresh()->is_active);

        // The lone administrator demoting themselves is refused by the
        // last-administrator rule, not the self-deactivation one.
        Livewire::test(EditUser::class, ['record' => $admin->getRouteKey()])
            ->fillForm(['roles' => [Role::findByName('Editor')->id]])
            ->call('save')
            ->assertNotified('Nothing was saved');

        $this->assertTrue($admin->fresh()->isAdmin());
    }

    public function test_the_administrator_role_and_roles_in_use_are_never_deleted(): void
    {
        $this->actingAs($this->userWithRole('Administrator'));

        $this->assertFalse(RoleResource::canDelete(Role::findByName('Administrator')));

        $this->userWithRole('Editor');
        $this->assertFalse(RoleResource::canDelete(Role::findByName('Editor')), 'Editor has a member');

        $this->assertTrue(RoleResource::canDelete($this->customRole('Unused', [])));
    }

    public function test_existing_accounts_get_the_role_their_old_column_named(): void
    {
        $id = \DB::table('users')->insertGetId([
            'name' => 'Legacy', 'email' => 'legacy@example.test', 'password' => bcrypt('x'),
            'role' => 'media', 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);

        Access::sync();

        $this->assertTrue(User::find($id)->hasRole('Media'));
    }
}
