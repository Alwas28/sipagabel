<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserApprovalControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_approves_a_pending_account(): void
    {
        $admin = User::factory()->admin()->create();
        $account = User::factory()->pendingApproval()->create();

        $this->actingAs($admin)->post(route('admin.users.approval.store', $account))->assertSessionHas('status');

        $this->assertTrue($account->fresh()->isApproved());
        $this->assertSame($admin->id, $account->fresh()->approved_by);
    }

    public function test_revoked_account_loses_access_immediately(): void
    {
        $account = User::factory()->create();

        $this->actingAs(User::factory()->admin()->create())->delete(route('admin.users.approval.destroy', $account));

        $this->actingAs($account->fresh())->get(route('dashboard'))->assertRedirect(route('approval.pending'));
    }

    public function test_admin_cannot_revoke_own_access(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->delete(route('admin.users.approval.destroy', $admin))->assertForbidden();

        $this->assertTrue($admin->fresh()->isApproved());
    }
}
