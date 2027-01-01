<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

#[Signature('app:create-admin')]
#[Description('Membuat akun admin yang langsung terverifikasi')]
class CreateAdminCommand extends Command
{
    public function handle(): int
    {
        $input = [
            'name' => $this->ask('Nama'),
            'email' => Str::lower((string) $this->ask('Email')),
            'password' => $this->secret('Password'),
            'password_confirmation' => $this->secret('Ulangi password'),
        ];

        $validator = Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique(User::class)],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        $admin = new User($validator->safe()->only(['name', 'email', 'password']));
        $admin->role()->associate(Role::admin());
        $admin->approved_at = now();
        $admin->save();

        $this->info("Admin {$admin->email} berhasil dibuat.");

        return self::SUCCESS;
    }
}
