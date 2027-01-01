<?php

namespace Tests\Feature\Admin;

use App\Enums\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_role_gives_its_users_exactly_the_chosen_access(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.roles.store'), ['name' => 'Penguji', 'permissions' => ['view-respondents', 'view-activity-log']])
            ->assertRedirect(route('admin.roles.index'));

        $this->actingAs(User::factory()->for(Role::where('name', 'Penguji')->sole())->create());

        $this->get(route('respondents.index'))->assertOk()
            ->assertSee('href="'.route('admin.activity-log.index').'"', false)
            ->assertDontSee('href="'.route('exports.index').'"', false)
            ->assertDontSee('href="'.route('admin.users.index').'"', false);
        $this->get(route('admin.activity-log.index'))->assertOk();
        $this->get(route('exports.index'))->assertForbidden();
        $this->get(route('admin.users.index'))->assertForbidden();
    }

    public function test_updating_a_role_replaces_its_permissions(): void
    {
        $role = Role::factory()->granting(Permission::ExportData)->create();

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.roles.update', $role), ['name' => 'Guru', 'permissions' => ['view-respondents']])
            ->assertSessionHasNoErrors();

        $user = User::factory()->for($role->fresh())->create();
        $this->assertSame('Guru', $user->role->name);
        $this->assertTrue($user->can('view-respondents'));
        $this->assertFalse($user->can('export-data'));
    }

    public function test_role_can_have_no_permissions(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.roles.update', Role::default()), ['name' => 'Peneliti'])
            ->assertSessionHasNoErrors();

        $this->assertFalse(User::factory()->create()->can('manage-questionnaires'));
    }

    public function test_rejects_a_duplicate_name_and_an_unknown_permission(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.roles.store'), ['name' => 'Peneliti', 'permissions' => ['manage-users']])
            ->assertSessionHasErrors([
                'name' => 'Nama role sudah terdaftar.',
                'permissions.0' => 'Hak akses yang dipilih tidak tersedia.',
            ]);

        $this->assertDatabaseCount('roles', 2);
    }

    public function test_admin_role_cannot_be_changed_or_deleted(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->put(route('admin.roles.update', Role::admin()), ['name' => 'Lain'])->assertForbidden();
        $this->delete(route('admin.roles.destroy', Role::admin()))->assertForbidden();

        $this->assertSame('Admin', Role::admin()->name);
    }

    public function test_only_an_unused_custom_role_can_be_deleted(): void
    {
        $unused = Role::factory()->granting(Permission::ExportData)->create();
        $used = Role::factory()->create();
        User::factory()->for($used)->create();
        $this->actingAs(User::factory()->admin()->create());

        $this->delete(route('admin.roles.destroy', $unused))->assertRedirect(route('admin.roles.index'));
        $this->delete(route('admin.roles.destroy', $used))->assertForbidden();
        $this->delete(route('admin.roles.destroy', Role::default()))->assertForbidden();

        $this->assertModelMissing($unused);
        $this->assertModelExists($used);
    }

    public function test_users_without_the_admin_role_cannot_manage_roles(): void
    {
        $role = Role::factory()->granting(...Permission::cases())->create();
        $this->actingAs(User::factory()->for($role)->create());

        $this->get(route('admin.roles.index'))->assertForbidden();
        $this->post(route('admin.roles.store'), ['name' => 'Curang'])->assertForbidden();
        $this->put(route('admin.roles.update', $role), ['name' => 'Curang'])->assertForbidden();

        $this->assertDatabaseMissing('roles', ['name' => 'Curang']);
    }

    public function test_pages_render(): void
    {
        $role = Role::factory()->granting(Permission::ExportData)->create(['name' => '<b>Guru</b>']);
        $this->actingAs(User::factory()->admin()->create());

        $this->get(route('admin.roles.index'))->assertOk()->assertSee('Semua akses')->assertDontSee('<b>Guru</b>', false);
        $this->get(route('admin.roles.create'))->assertOk()->assertSee('Tambah role');
        $this->get(route('admin.roles.edit', $role))->assertOk()->assertSee('Ubah role');
    }

    public function test_unapproved_account_has_no_permissions(): void
    {
        $this->assertFalse(User::factory()->pendingApproval()->create()->can('manage-questionnaires'));
    }
}
