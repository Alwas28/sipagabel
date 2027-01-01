<?php

namespace Tests\Feature;

use App\Enums\Cohort;
use App\Mail\ResultLinkMail;
use App\Models\DecisionConfig;
use App\Models\InstrumentVersion;
use App\Models\Questionnaire;
use App\Models\ResponseSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class FillControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_flow_stores_answers_and_shows_the_result(): void
    {
        $questionnaire = Questionnaire::factory()->open()->create();
        $session = $this->start($questionnaire, 'agreed');

        $this->post(route('fill.identity.update', $questionnaire), $this->identity($questionnaire))
            ->assertRedirect(route('fill.statements', [$questionnaire, 1]));

        for ($page = 1; $page <= 6; $page++) {
            $this->get(route('fill.statements', [$questionnaire, $page]))->assertOk()->assertSee("Bagian {$page} dari 6");
            $this->post(route('fill.statements.update', [$questionnaire, $page]), ['answers' => $this->pageAnswers($page, 3)])
                ->assertRedirect($page === 6 ? route('fill.review', $questionnaire) : route('fill.statements', [$questionnaire, $page + 1]));
        }

        $this->get(route('fill.review', $questionnaire))->assertOk()->assertSee('Semua respons Anda bernilai sama');
        $response = $this->post(route('fill.submit', $questionnaire), $this->payload($session, 3));

        $session->refresh();
        $response->assertRedirect(route('result.show', $session->result_token));
        $this->assertSame(18, $session->responses()->count());
        $this->assertSame(Cohort::Pilot, $session->cohort);
        $this->assertFalse($session->is_test);
        $this->assertSame('R24', $session->profile->terminal_rule->value);
        $this->assertNull($session->draft_answers);
        $this->get(route('result.show', $session->result_token))
            ->assertOk()
            ->assertSee('Saat ini skor preferensi Visual, Auditori, dan Kinestetik relatif merata menurut kriteria sistem.')
            ->assertSee('18 / 24')
            ->assertDontSee('Siti Aminah');
    }

    /**
     * @param  array{V: int, A: int, K: int}  $values
     */
    #[DataProvider('resultTexts')]
    public function test_result_uses_the_exact_text_for_each_rule(array $values, string $rule, string $text): void
    {
        $session = ResponseSession::factory()->identified()->submitted($values['V'], $values['A'], $values['K'])->create();

        $this->assertSame($rule, $session->profile->terminal_rule->value);
        $this->get(route('result.show', $session->result_token))->assertOk()->assertSee($text);
    }

    /**
     * @return array<string, array{array<string, int>, string, string}>
     */
    public static function resultTexts(): array
    {
        return [
            'none' => [['V' => 2, 'A' => 2, 'K' => 1], 'R21', 'belum menunjukkan preferensi kuat pada salah satu modalitas'],
            'one' => [['V' => 4, 'A' => 2, 'K' => 2], 'R22', 'Saat ini skor preferensi Visual paling menonjol menurut kriteria sistem.'],
            'two' => [['V' => 2, 'A' => 4, 'K' => 4], 'R23', 'Saat ini profil preferensi Anda mencakup Auditori dan Kinestetik dengan skor yang berdekatan.'],
            'three' => [['V' => 4, 'A' => 4, 'K' => 4], 'R24', 'Saat ini skor preferensi Visual, Auditori, dan Kinestetik relatif merata menurut kriteria sistem.'],
        ];
    }

    public function test_declining_research_asks_for_no_identity_and_allows_repeat_fills(): void
    {
        $questionnaire = Questionnaire::factory()->open()->create();

        foreach ([1, 2] as $attempt) {
            $session = $this->start($questionnaire, 'declined');
            $this->get(route('fill.identity', $questionnaire))->assertOk()->assertDontSee('Nama lengkap')->assertDontSee('name="student_number"', false);
            $this->post(route('fill.identity.update', $questionnaire), $this->identity($questionnaire))->assertSessionHasNoErrors();
            $this->submit($questionnaire, $session, 2)->assertSessionHasNoErrors();
        }

        $this->assertSame(2, ResponseSession::submitted()->count());
        $this->assertDatabaseEmpty('participants');
        $this->assertSame(0, ResponseSession::forResearch()->count());
    }

    public function test_consent_is_required(): void
    {
        $questionnaire = Questionnaire::factory()->open()->create();

        $this->post(route('fill.start', $questionnaire))->assertSessionHasErrors('consent');
        $this->assertDatabaseEmpty('response_sessions');
    }

    public function test_student_number_can_be_used_once_per_questionnaire(): void
    {
        $questionnaire = Questionnaire::factory()->open()->create();
        ResponseSession::factory()->for($questionnaire)->identified(['student_number' => 'A 123'])->submitted()->create();

        $this->start($questionnaire, 'agreed');
        $this->post(route('fill.identity.update', $questionnaire), $this->identity($questionnaire, ['student_number' => 'a123']))
            ->assertSessionHasErrors(['student_number' => 'NIM/NIS ini sudah mengisi kuesioner ini. Hubungi peneliti jika ada kesalahan.']);

        $other = Questionnaire::factory()->open()->create();
        $this->start($other, 'agreed');
        $this->post(route('fill.identity.update', $other), $this->identity($other, ['student_number' => 'A123']))->assertSessionHasNoErrors();
    }

    public function test_second_open_form_with_the_same_number_cannot_be_submitted(): void
    {
        $questionnaire = Questionnaire::factory()->open()->create();
        $first = ResponseSession::factory()->for($questionnaire)->identified(['student_number' => '123'])->create();
        $second = ResponseSession::factory()->for($questionnaire)->identified(['student_number' => '123'])->create();

        $this->submit($questionnaire, $first, 3)->assertSessionHasNoErrors();
        $this->submit($questionnaire, $second, 3)->assertSessionHasErrors('student_number');

        $this->assertFalse($second->fresh()->isSubmitted());
        $this->assertSame(0, $second->responses()->count());
        $this->assertNull($second->profile);
    }

    public function test_repeated_submission_returns_the_first_result(): void
    {
        $session = ResponseSession::factory()->identified()->create();

        $this->submit($session->questionnaire, $session, 4);
        $this->submit($session->questionnaire, $session, 1)->assertRedirect(route('result.show', $session->result_token));

        $this->assertSame(18, $session->responses()->count());
        $this->assertSame(24, $session->profile->score_v);
    }

    public function test_json_submission_returns_the_contract_from_the_specification(): void
    {
        $session = ResponseSession::factory()->identified()->create();

        $this->postJson(route('fill.submit', $session->questionnaire), $this->payload($session, 3))
            ->assertOk()
            ->assertJson([
                'score_v' => 18, 'score_a' => 18, 'score_k' => 18, 'H' => 'VAK', 'terminal_rule' => 'R24', 'uniform_flag' => true,
                'T' => 15, 'D' => 3, 'instrument_version' => '2.0-RC1', 'config_id' => '2.0-RC1/T15/D3',
            ])
            ->assertJsonCount(18, 'trace');
    }

    /**
     * @param  callable(array<string, mixed>): array<string, mixed>  $change
     */
    #[DataProvider('invalidPayloads')]
    public function test_invalid_submission_is_rejected_without_saving_anything(callable $change): void
    {
        $session = ResponseSession::factory()->identified()->create();

        $this->postJson(route('fill.submit', $session->questionnaire), $change($this->payload($session, 3)))->assertUnprocessable();

        $this->assertFalse($session->fresh()->isSubmitted());
        $this->assertDatabaseEmpty('responses');
        $this->assertDatabaseEmpty('profiles');
    }

    /**
     * @return array<string, array{callable}>
     */
    public static function invalidPayloads(): array
    {
        $withValue = fn (mixed $value): callable => function (array $payload) use ($value): array {
            $payload['responses'][0]['value'] = $value;

            return $payload;
        };

        return [
            'missing item' => [function (array $payload): array {
                array_pop($payload['responses']);

                return $payload;
            }],
            'duplicate item' => [function (array $payload): array {
                $payload['responses'][1]['item_id'] = 'I01';

                return $payload;
            }],
            'unknown item' => [function (array $payload): array {
                $payload['responses'][0]['item_id'] = 'I99';

                return $payload;
            }],
            'zero' => [$withValue(0)],
            'five' => [$withValue(5)],
            'decimal' => [$withValue(2.5)],
            'text' => [$withValue('tiga')],
            'null' => [$withValue(null)],
            'nested' => [$withValue(['3'])],
            'other version' => [fn (array $payload): array => [...$payload, 'instrument_version' => '1.0']],
            'other parameters' => [fn (array $payload): array => [...$payload, 'config_id' => '2.0-RC1/T14/D3']],
        ];
    }

    public function test_submission_needs_the_matching_secret_token(): void
    {
        $session = ResponseSession::factory()->identified()->create();

        $this->post(route('fill.submit', $session->questionnaire), [...$this->payload($session, 3), 'submission_token' => 'salah'])->assertNotFound();
        $this->assertFalse($session->fresh()->isSubmitted());
    }

    public function test_page_cannot_be_skipped_and_every_statement_is_required(): void
    {
        $questionnaire = Questionnaire::factory()->open()->create();
        $this->start($questionnaire, 'declined');
        $this->get(route('fill.statements', [$questionnaire, 1]))->assertRedirect(route('fill.identity', $questionnaire));
        $this->post(route('fill.identity.update', $questionnaire), $this->identity($questionnaire));

        $this->get(route('fill.statements', [$questionnaire, 4]))->assertRedirect(route('fill.statements', [$questionnaire, 1]));
        $this->get(route('fill.review', $questionnaire))->assertRedirect(route('fill.statements', [$questionnaire, 1]));
        $this->post(route('fill.statements.update', [$questionnaire, 1]), ['answers' => ['I01' => '3']])
            ->assertSessionHasErrors(['answers.I02', 'answers.I03'])
            ->assertSessionDoesntHaveErrors('answers.I01');
    }

    public function test_going_back_keeps_the_answers_already_chosen(): void
    {
        $questionnaire = Questionnaire::factory()->open()->create();
        $session = $this->start($questionnaire, 'declined');
        $this->post(route('fill.identity.update', $questionnaire), $this->identity($questionnaire));
        $this->post(route('fill.statements.update', [$questionnaire, 1]), ['answers' => $this->pageAnswers(1, 2)]);

        $this->post(route('fill.statements.update', [$questionnaire, 2]), ['answers' => ['I04' => '4'], 'direction' => 'back'])
            ->assertRedirect(route('fill.statements', [$questionnaire, 1]));

        $this->assertEquals(['I01' => 2, 'I02' => 2, 'I03' => 2, 'I04' => 4], $session->fresh()->draft_answers);
    }

    public function test_unfinished_fill_can_be_resumed_or_discarded(): void
    {
        $questionnaire = Questionnaire::factory()->open()->create();
        $session = $this->start($questionnaire, 'agreed');

        $this->get(route('fill.show', $questionnaire))->assertSee('Pengisian belum selesai');
        $this->post(route('fill.reset', $questionnaire))->assertRedirect(route('fill.show', $questionnaire));
        $this->assertModelMissing($session);
    }

    public function test_unfinished_fill_expires_after_a_day_and_is_pruned(): void
    {
        $questionnaire = Questionnaire::factory()->open()->create();
        $expired = $this->start($questionnaire, 'agreed');
        $submitted = ResponseSession::factory()->for($questionnaire)->identified()->submitted()->create();
        $this->travel(25)->hours();
        $recent = ResponseSession::factory()->for($questionnaire)->create();

        $this->get(route('fill.identity', $questionnaire))->assertRedirect(route('fill.show', $questionnaire));
        $this->artisan('app:prune-drafts')->assertSuccessful();

        $this->assertModelMissing($expired);
        $this->assertModelExists($submitted);
        $this->assertModelExists($recent);
    }

    public function test_closed_draft_and_out_of_period_questionnaires_cannot_be_filled(): void
    {
        $questionnaires = [
            Questionnaire::factory()->create(),
            Questionnaire::factory()->open()->create(['starts_on' => now()->addDays(2)]),
            Questionnaire::factory()->open()->create(['ends_on' => now()->subDays(2)]),
        ];

        foreach ($questionnaires as $questionnaire) {
            $this->get(route('fill.show', $questionnaire))->assertOk()->assertSee('belum dibuka atau sudah ditutup');
            $this->post(route('fill.start', $questionnaire), ['consent' => 'agreed'])->assertRedirect(route('fill.show', $questionnaire));
        }

        $this->assertDatabaseEmpty('response_sessions');
    }

    public function test_questionnaire_closed_midway_refuses_the_submission(): void
    {
        $session = ResponseSession::factory()->identified()->create();
        $session->questionnaire->forceFill(['status' => 'closed'])->save();

        $this->submit($session->questionnaire, $session, 3)->assertRedirect(route('fill.show', $session->questionnaire));
        $this->assertFalse($session->fresh()->isSubmitted());
    }

    public function test_trial_on_a_draft_is_marked_as_test_data_once(): void
    {
        $questionnaire = Questionnaire::factory()->create();
        $trial = $this->actingAs($questionnaire->owner)->post(route('questionnaires.trial', $questionnaire));
        $this->keepCookies($trial);

        $this->get(route('fill.show', $questionnaire))->assertOk()->assertSee('Mode uji coba');
        $session = $this->start($questionnaire, 'agreed');

        $this->assertTrue($session->is_test);
        $this->assertSame(Cohort::Test, $session->cohort);
        $this->post(route('fill.identity.update', $questionnaire), $this->identity($questionnaire));
        $this->submit($questionnaire, $session, 3)->assertRedirect(route('result.show', $session->result_token));
        $this->assertSame(0, ResponseSession::counted()->count());
        $this->assertNull($session->fresh()->active_key);
    }

    public function test_parameter_change_affects_only_new_activations(): void
    {
        $session = ResponseSession::factory()->identified()->create();
        $config = DecisionConfig::create(['config_key' => '2.0-RC1/T20/D1', 'rules_version' => '2.0-RC1', 'threshold' => 20, 'tolerance' => 1]);
        $config->activate($session->questionnaire->owner);

        $this->submit($session->questionnaire, $session, 3);

        $this->assertSame('R24', $session->profile->terminal_rule->value);
        $this->assertSame('2.0-RC1/T15/D3', $session->decisionConfig->config_key);
    }

    public function test_result_link_is_mailed_only_when_an_email_was_given(): void
    {
        Mail::fake();
        $with = ResponseSession::factory()->identified(['email' => 'siti@example.com'])->create();
        $without = ResponseSession::factory()->identified()->create();

        $this->submit($with->questionnaire, $with, 3);
        $this->submit($without->questionnaire, $without, 3);

        Mail::assertSentCount(1);
        Mail::assertSent(ResultLinkMail::class, fn (ResultLinkMail $mail): bool => $mail->hasTo('siti@example.com')
            && str_contains($mail->render(), route('result.show', $with->result_token)));
    }

    public function test_result_needs_the_private_token_of_a_submitted_fill(): void
    {
        $unfinished = ResponseSession::factory()->identified()->create();

        $this->get(route('result.show', $unfinished->result_token))->assertNotFound();
        $this->get(route('result.show', 'tidak-ada'))->assertNotFound();
    }

    public function test_links_from_version_one_show_a_closed_page(): void
    {
        $this->get('/kuesioner/eyJpdiI6ImFiYyIsInZhbHVlIjoiL2RlZiJ9')->assertOk()->assertSee('Kuesioner versi ini sudah ditutup');
    }

    private function start(Questionnaire $questionnaire, string $consent): ResponseSession
    {
        $response = $this->post(route('fill.start', $questionnaire), ['consent' => $consent])->assertRedirect(route('fill.identity', $questionnaire));
        $this->keepCookies($response);

        return $questionnaire->responseSessions()->latest('id')->firstOrFail();
    }

    /**
     * Send back the cookies a browser would keep.
     */
    private function keepCookies(TestResponse $response): void
    {
        foreach ($response->headers->getCookies() as $cookie) {
            if (str_starts_with($cookie->getName(), 'pengisian_') || str_starts_with($cookie->getName(), 'uji_')) {
                $this->withCookie($cookie->getName(), (string) $response->getCookie($cookie->getName())?->getValue());
            }
        }
    }

    private function submit(Questionnaire $questionnaire, ResponseSession $session, int $value): TestResponse
    {
        return $this->post(route('fill.submit', $questionnaire), $this->payload($session, $value));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function identity(Questionnaire $questionnaire, array $overrides = []): array
    {
        return [
            'name' => 'Siti Aminah',
            'student_number' => '2101001',
            'age' => 20,
            'questionnaire_group_id' => $questionnaire->groups()->firstOrFail()->id,
            ...$overrides,
        ];
    }

    /**
     * @return array<string, string>
     */
    private function pageAnswers(int $page, int $value): array
    {
        return InstrumentVersion::active()->items->forPage($page, 3)->mapWithKeys(fn ($item): array => [$item->item_key => (string) $value])->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(ResponseSession $session, int $value): array
    {
        return [
            'session_id' => $session->code,
            'submission_token' => $session->submission_token,
            'instrument_version' => $session->instrumentVersion->version,
            'config_id' => $session->decisionConfig->config_key,
            'responses' => $session->instrumentVersion->items->map(fn ($item): array => ['item_id' => $item->item_key, 'value' => (string) $value])->all(),
        ];
    }
}
