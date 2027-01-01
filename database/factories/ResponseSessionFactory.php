<?php

namespace Database\Factories;

use App\Enums\ConsentStatus;
use App\Models\DecisionConfig;
use App\Models\InstrumentVersion;
use App\Models\Questionnaire;
use App\Models\ResponseSession;
use App\Services\SubmitResponses;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ResponseSession>
 */
class ResponseSessionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'questionnaire_id' => Questionnaire::factory()->open(),
            'questionnaire_group_id' => fn (array $attributes) => Questionnaire::findOrFail($attributes['questionnaire_id'])->groups()->firstOrFail()->id,
            'instrument_version_id' => fn () => InstrumentVersion::active()->id,
            'decision_config_id' => fn () => DecisionConfig::active()->id,
            'cohort' => fn (array $attributes) => Questionnaire::findOrFail($attributes['questionnaire_id'])->cohort,
            'is_test' => false,
            'consent_status' => ConsentStatus::Agreed,
        ];
    }

    public function declined(): static
    {
        return $this->state(['consent_status' => ConsentStatus::Declined]);
    }

    /**
     * @param  array<string, mixed>  $participant
     */
    public function identified(array $participant = []): static
    {
        return $this->afterCreating(fn (ResponseSession $session) => $session->participant()->create([
            'name' => fake()->name(),
            'student_number' => (string) fake()->unique()->numberBetween(10000, 99999),
            'age' => 20,
            ...$participant,
        ]));
    }

    /**
     * Submit with the same value for every statement of a modality.
     */
    public function submitted(int $visual = 3, int $auditory = 2, int $kinesthetic = 2): static
    {
        return $this->afterCreating(function (ResponseSession $session) use ($visual, $auditory, $kinesthetic): void {
            $values = ['V' => $visual, 'A' => $auditory, 'K' => $kinesthetic];
            $responses = array_map(
                fn (array $item): array => ['item_id' => $item['item_id'], 'value' => $values[$item['modality']]],
                $session->instrumentVersion->scoringItems(),
            );

            $submitted = app(SubmitResponses::class)->handle(
                $session->unsetRelations(),
                $responses,
                $session->instrumentVersion->version,
                $session->decisionConfig->config_key,
            );
            $session->setRawAttributes($submitted->getAttributes(), true);
        });
    }
}
