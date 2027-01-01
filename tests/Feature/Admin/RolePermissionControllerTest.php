<?php

namespace Tests\Feature\Admin;

use App\Enums\Permission;
use App\Enums\UserRole;
use App\Models\RolePermission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RolePermissionControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_removed_permission_hides_the_menu_and_blocks_the_page_for_researchers(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.roles.update'), ['permissions' => ['manage-questionnaires']])
            ->assertSessionHasNoErrors();

        $this->actingAs(User::factory()->create());
        $this->get(route('exports.index'))->assertForbidden();
        $this->get(route('questionnaires.index'))->assertOk()
            ->assertDontSee('href="'.route('exports.index').'"', false);
    }

    public function test_admin_keeps_every_permission_when_all_are_removed_from_researchers(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->put(route('admin.roles.update'), [])->assertSessionHasNoErrors();

        $this->assertSame([], RolePermission::valuesFor(UserRole::Researcher));
        foreach (Permission::cases() as $permission) {
            $this->assertTrue($admin->can($permission->value));
        }
    }

    public function test_permission_can_be_granted_again(): void
    {
        RolePermission::sync(UserRole::Researcher, []);

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.roles.update'), ['permissions' => ['export-data']]);

        $this->assertTrue(User::factory()->create()->can('export-data'));
    }

    public function test_rejects_a_permission_that_cannot_be_granted(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.roles.update'), ['permissions' => ['manage-roles']])
            ->assertSessionHasErrors(['permissions.0' => 'Hak akses yang dipilih tidak tersedia.']);

        $this->assertCount(4, RolePermission::valuesFor(UserRole::Researcher));
    }

    public function test_researcher_cannot_change_role_permissions(): void
    {
        $this->actingAs(User::factory()->create())
            ->put(route('admin.roles.update'), ['permissions' => []])
            ->assertForbidden();

        $this->assertCount(4, RolePermission::valuesFor(UserRole::Researcher));
    }

    public function test_unapproved_researcher_has_no_permissions(): void
    {
        $this->assertFalse(User::factory()->pendingApproval()->create()->can('manage-questionnaires'));
    }
}
