<?php

namespace Database\Factories;

use App\Enums\Audience;
use App\Enums\Cohort;
use App\Enums\QuestionnaireStatus;
use App\Models\DecisionConfig;
use App\Models\Institution;
use App\Models\InstrumentVersion;
use App\Models\Questionnaire;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Questionnaire>
 */
class QuestionnaireFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => 'Kuesioner '.fake()->unique()->numberBetween(1, 99999),
            'description' => 'Kuesioner untuk pengujian.',
            'institution_id' => Institution::factory(),
            'owner_id' => User::factory(),
            'audience' => Audience::UniversityStudent,
            'cohort' => Cohort::Pilot,
            'status' => QuestionnaireStatus::Draft,
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(fn (Questionnaire $questionnaire) => $questionnaire->groups()->create(['name' => 'Kelas A']));
    }

    public function open(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => QuestionnaireStatus::Active,
            'instrument_version_id' => InstrumentVersion::active()->id,
            'decision_config_id' => DecisionConfig::active()->id,
            'activated_at' => now(),
        ]);
    }
}
