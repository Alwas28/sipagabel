<?php

namespace Database\Factories;

use App\Enums\Permission;
use App\Models\Role;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Role>
 */
class RoleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['name' => fake()->unique()->jobTitle()];
    }

    public function granting(Permission ...$permissions): static
    {
        return $this->afterCreating(function (Role $role) use ($permissions): void {
            $role->saveWithPermissions($role->name, array_column($permissions, 'value'));
        });
    }
}
