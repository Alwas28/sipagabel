<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_gives_the_same_answer_for_registered_and_unknown_emails(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $message = 'Jika email terdaftar, tautan untuk mengatur ulang password akan dikirim.';

        $this->post(route('password.email'), ['email' => $user->email])->assertSessionHas('status', $message);
        $this->post(route('password.email'), ['email' => 'tidakada@example.com'])->assertSessionHas('status', $message);

        Notification::assertSentTo($user, ResetPassword::class);
        Notification::assertCount(1);
    }

    public function test_valid_token_changes_the_password(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);

        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))->assertOk()->assertSee($user->email);
        $this->post(route('password.store'), [
            'token' => $token, 'email' => $user->email, 'password' => 'passwordbaru1', 'password_confirmation' => 'passwordbaru1',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('passwordbaru1', $user->fresh()->password));
    }

    public function test_invalid_token_leaves_the_password_unchanged(): void
    {
        $user = User::factory()->create();

        $this->post(route('password.store'), [
            'token' => 'palsu', 'email' => $user->email, 'password' => 'passwordbaru1', 'password_confirmation' => 'passwordbaru1',
        ])->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }
}
