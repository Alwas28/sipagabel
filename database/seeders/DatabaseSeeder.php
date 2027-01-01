<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed sample accounts for local development only. Create real admins with app:create-admin.
     */
    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }

        User::factory()->admin()->create(['name' => 'Admin Contoh', 'email' => 'admin@example.com']);
        User::factory()->create(['name' => 'Peneliti Contoh', 'email' => 'peneliti@example.com']);
        User::factory()->pendingApproval()->create(['name' => 'Pendaftar Contoh', 'email' => 'pendaftar@example.com']);
    }
}
