<?php

namespace Tests\Feature\Auth;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_account_is_an_unapproved_researcher_even_when_extra_fields_are_sent(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Peneliti Baru',
            'email' => 'Baru@Example.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'role_id' => Role::admin()->id,
            'approved_at' => now()->toDateTimeString(),
            'can_view_archive' => '1',
        ])->assertRedirect(route('approval.pending'));

        $user = User::where('email', 'baru@example.com')->sole();
        $this->assertTrue($user->role->is(Role::default()));
        $this->assertFalse($user->isApproved());
        $this->assertFalse($user->can_view_archive);
        $this->assertAuthenticatedAs($user);
    }

    public function test_rejects_an_empty_registration_in_indonesian(): void
    {
        $this->post(route('register.store'), [])->assertSessionHasErrors([
            'name' => 'Nama wajib diisi.',
            'email' => 'Email wajib diisi.',
            'password' => 'Password wajib diisi.',
        ]);
    }

    public function test_rejects_an_email_already_registered_in_different_letter_case(): void
    {
        User::factory()->create(['email' => 'ada@example.com']);

        $this->post(route('register.store'), [
            'name' => 'Ganda', 'email' => 'ADA@example.com', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->assertSessionHasErrors(['email' => 'Email sudah terdaftar.']);

        $this->assertDatabaseCount('users', 1);
    }

    public function test_rejects_a_password_without_numbers(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Lemah', 'email' => 'lemah@example.com', 'password' => 'hanyahuruf', 'password_confirmation' => 'hanyahuruf',
        ])->assertSessionHasErrors(['password' => 'Password harus memuat angka.']);
    }
}
