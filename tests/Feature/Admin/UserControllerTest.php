<?php

namespace Tests\Feature\Admin;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_researcher_cannot_reach_or_change_accounts(): void
    {
        $researcher = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $payload = ['name' => 'Diretas', 'email' => 'diretas@example.com', 'role_id' => Role::admin()->id, 'password' => 'diretas123', 'password_confirmation' => 'diretas123'];

        $this->actingAs($researcher);
        $this->get(route('admin.users.index'))->assertForbidden();
        $this->post(route('admin.users.store'), $payload)->assertForbidden();
        $this->put(route('admin.users.update', $admin), $payload)->assertForbidden();
        $this->put(route('admin.users.update', $researcher), $payload)->assertForbidden();
        $this->delete(route('admin.users.destroy', $admin))->assertForbidden();
        $this->post(route('admin.users.approval.store', $researcher))->assertForbidden();

        $this->assertTrue(Hash::check('password', $admin->fresh()->password));
        $this->assertFalse($researcher->fresh()->isAdmin());
        $this->assertDatabaseCount('users', 2);
    }

    public function test_list_shows_accounts_without_password_hashes_and_escapes_names(): void
    {
        $admin = User::factory()->admin()->create();
        $account = User::factory()->create(['name' => '<script>alert(1)</script>']);

        $this->actingAs($admin)->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee($account->email)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee($account->password, false);
    }

    public function test_pending_filter_lists_only_unapproved_accounts(): void
    {
        $pending = User::factory()->pendingApproval()->create();
        $approved = User::factory()->create();

        $this->actingAs(User::factory()->admin()->create())->get(route('admin.users.index', ['status' => 'menunggu']))
            ->assertSee($pending->email)
            ->assertDontSee($approved->email);
    }

    public function test_account_created_by_admin_is_approved_with_the_chosen_role(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Peneliti', 'email' => 'p@example.com', 'role_id' => Role::default()->id, 'can_view_archive' => '1',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('admin.users.index'));

        $account = User::where('email', 'p@example.com')->sole();
        $this->assertTrue($account->isApproved());
        $this->assertSame($admin->id, $account->approved_by);
        $this->assertTrue($account->role->is(Role::default()));
        $this->assertTrue($account->canViewArchive());
    }

    public function test_update_without_a_password_keeps_the_current_password(): void
    {
        $account = User::factory()->create();

        $this->actingAs(User::factory()->admin()->create())->put(route('admin.users.update', $account), [
            'name' => 'Nama Baru', 'email' => $account->email, 'role_id' => Role::admin()->id, 'password' => '', 'password_confirmation' => '',
        ])->assertSessionHasNoErrors();

        $account->refresh();
        $this->assertSame('Nama Baru', $account->name);
        $this->assertTrue($account->isAdmin());
        $this->assertTrue(Hash::check('password', $account->password));
    }

    public function test_rejects_an_unknown_role(): void
    {
        $account = User::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.users.update', $account), ['name' => 'A', 'email' => $account->email, 'role_id' => 999])
            ->assertSessionHasErrors(['role_id' => 'Role yang dipilih tidak tersedia.']);
    }

    public function test_admin_can_edit_own_profile_but_not_own_role(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->put(route('admin.users.update', $admin), [
            'name' => 'Admin Baru', 'email' => $admin->email, 'role_id' => Role::default()->id,
        ])->assertSessionHasNoErrors();

        $this->assertSame('Admin Baru', $admin->fresh()->name);
        $this->assertTrue($admin->fresh()->isAdmin());
    }

    public function test_forms_render(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('admin.users.create'))->assertOk()->assertSee('Tambah pengguna');
        $this->get(route('admin.users.edit', User::factory()->create()))->assertOk()->assertSee('name="role_id"', false);
        $this->get(route('admin.users.edit', $admin))->assertOk()->assertDontSee('name="role_id"', false);
    }

    public function test_deletes_an_unapproved_account_only(): void
    {
        $pending = User::factory()->pendingApproval()->create();
        $approved = User::factory()->create();
        $this->actingAs(User::factory()->admin()->create());

        $this->delete(route('admin.users.destroy', $pending))->assertRedirect(route('admin.users.index'));
        $this->delete(route('admin.users.destroy', $approved))->assertForbidden();

        $this->assertModelMissing($pending);
        $this->assertModelExists($approved);
    }
}
