<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ApprovalGateTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string}>
     */
    public static function protectedRoutes(): array
    {
        return [
            'dashboard' => ['dashboard'],
            'password' => ['account.password.edit'],
            'users' => ['admin.users.index'],
            'new user' => ['admin.users.create'],
        ];
    }

    #[DataProvider('protectedRoutes')]
    public function test_guest_is_redirected_to_login(string $route): void
    {
        $this->get(route($route))->assertRedirect(route('login'));
    }

    #[DataProvider('protectedRoutes')]
    public function test_unapproved_admin_is_redirected_to_the_pending_page(string $route): void
    {
        $user = User::factory()->admin()->pendingApproval()->create();

        $this->actingAs($user)->get(route($route))->assertRedirect(route('approval.pending'));
    }

    public function test_pending_page_tells_the_user_to_wait(): void
    {
        $user = User::factory()->pendingApproval()->create();

        $this->actingAs($user)->get(route('approval.pending'))->assertOk()->assertSee('Menunggu verifikasi')->assertSee($user->email);
    }

    public function test_approved_user_skips_the_pending_page(): void
    {
        $this->actingAs(User::factory()->create())->get(route('approval.pending'))->assertRedirect(route('dashboard'));
    }

    public function test_home_page_is_public(): void
    {
        $this->get(route('home'))->assertOk()->assertSee('bahan refleksi tentang cara belajar')->assertSee(route('register'));
        $this->actingAs(User::factory()->create())->get(route('home'))->assertOk()->assertSee(route('dashboard'))->assertDontSee(route('register'));
    }
}
