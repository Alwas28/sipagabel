<?php

namespace Tests\Feature\Console;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_an_approved_admin(): void
    {
        $this->artisan('app:create-admin')
            ->expectsQuestion('Nama', 'Admin')
            ->expectsQuestion('Email', 'Admin@Example.com')
            ->expectsQuestion('Password', 'rahasia123')
            ->expectsQuestion('Ulangi password', 'rahasia123')
            ->assertSuccessful();

        $admin = User::where('email', 'admin@example.com')->sole();
        $this->assertTrue($admin->isAdmin());
        $this->assertTrue($admin->isApproved());
    }

    public function test_fails_when_the_passwords_differ(): void
    {
        $this->artisan('app:create-admin')
            ->expectsQuestion('Nama', 'Admin')
            ->expectsQuestion('Email', 'admin@example.com')
            ->expectsQuestion('Password', 'rahasia123')
            ->expectsQuestion('Ulangi password', 'berbeda123')
            ->expectsOutput('Ulangan password tidak sama.')
            ->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }
}
