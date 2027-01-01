<?php

namespace Database\Factories;

use App\Enums\InstitutionType;
use App\Models\Institution;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Institution>
 */
class InstitutionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'SMA Negeri '.fake()->unique()->numberBetween(1, 99999),
            'type' => InstitutionType::School,
            'city' => 'Kendari',
        ];
    }
}
