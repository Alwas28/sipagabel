<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivityLogControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_log_lists_and_filters_actions(): void
    {
        $this->actingAs(User::factory()->admin()->create(['name' => 'Admin Utama']));
        AuditLog::record('export.created', ['jumlah' => 12]);
        AuditLog::record('instrument.released', ['versi' => '2.1']);

        $this->get(route('admin.activity-log.index'))->assertOk()->assertSee('Admin Utama')->assertSee('Jumlah: 12')->assertSee('Versi: 2.1');
        $this->get(route('admin.activity-log.index', ['tindakan' => 'export.created']))->assertSee('Jumlah: 12')->assertDontSee('Versi: 2.1');
    }

    public function test_access_changes_are_recorded(): void
    {
        $account = User::factory()->pendingApproval()->create();
        $this->actingAs(User::factory()->admin()->create());

        $this->post(route('admin.users.approval.store', $account));
        $this->put(route('admin.users.update', $account), ['name' => 'Nama baru', 'email' => $account->email, 'role_id' => $account->role_id]);
        $this->put(route('admin.users.update', $account), ['name' => 'Nama baru', 'email' => $account->email, 'role_id' => Role::admin()->id]);
        $this->post(route('admin.roles.store'), ['name' => 'Penguji']);

        $this->assertSame(
            ['diverifikasi', 'role diubah', 'dibuat'],
            AuditLog::orderBy('id')->get()->map(fn (AuditLog $log): string => $log->details['tindakan'])->all(),
        );
    }
}
