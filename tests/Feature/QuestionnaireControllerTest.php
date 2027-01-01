<?php

namespace Tests\Feature;

use App\Enums\Audience;
use App\Enums\Cohort;
use App\Enums\QuestionnaireStatus;
use App\Models\Institution;
use App\Models\InstrumentVersion;
use App\Models\Questionnaire;
use App\Models\ResponseSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuestionnaireControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_researcher_creates_a_draft_with_groups_and_a_short_code(): void
    {
        $researcher = User::factory()->create();

        $this->actingAs($researcher)
            ->post(route('questionnaires.store'), $this->formData(['groups' => "XI IPA 1\r\n  XI  IPA 2 \r\n\r\nxi ipa 1"]))
            ->assertSessionHasNoErrors();

        $questionnaire = Questionnaire::sole();
        $this->assertSame($researcher->id, $questionnaire->owner_id);
        $this->assertSame(QuestionnaireStatus::Draft, $questionnaire->status);
        $this->assertSame(['XI IPA 1', 'XI IPA 2'], $questionnaire->groups()->orderBy('name')->pluck('name')->all());
        $this->assertMatchesRegularExpression('/^[2-9A-HJKMNP-Z]{8}$/', $questionnaire->code);
    }

    public function test_main_data_is_refused_until_an_admin_opens_it(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post(route('questionnaires.store'), $this->formData(['cohort' => 'main']))->assertSessionHasErrors('cohort');

        InstrumentVersion::active()->update(['main_opened_at' => now()]);
        $this->post(route('questionnaires.store'), $this->formData(['cohort' => 'main']))->assertSessionHasNoErrors();
    }

    public function test_form_explains_the_kinds_of_data_and_offers_main_only_when_opened(): void
    {
        $this->actingAs(User::factory()->create());
        Institution::factory()->create();

        $this->get(route('questionnaires.create'))
            ->assertSee('Pilot (uji instrumen)')
            ->assertDontSee('Utama (data penelitian)')
            ->assertSee('Pilihan ini muncul setelah dibuka admin.');

        InstrumentVersion::active()->update(['main_opened_at' => now()]);
        $this->get(route('questionnaires.create'))
            ->assertSee('Utama (data penelitian)')
            ->assertDontSee('Pilihan ini muncul setelah dibuka admin.');
    }

    public function test_test_cohort_cannot_be_chosen(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('questionnaires.store'), $this->formData(['cohort' => 'test']))
            ->assertSessionHasErrors('cohort');
    }

    public function test_end_date_cannot_be_before_the_start_date(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('questionnaires.store'), $this->formData(['starts_on' => '2027-02-02', 'ends_on' => '2027-02-01']))
            ->assertSessionHasErrors('ends_on');
    }

    public function test_activation_locks_the_instrument_version_and_parameters(): void
    {
        $questionnaire = Questionnaire::factory()->create();

        $this->actingAs($questionnaire->owner)
            ->put(route('questionnaires.status', $questionnaire), ['status' => 'active'])
            ->assertSessionHasNoErrors();

        $questionnaire->refresh();
        $this->assertSame(QuestionnaireStatus::Active, $questionnaire->status);
        $this->assertSame('2.0-RC1', $questionnaire->instrumentVersion->version);
        $this->assertSame('2.0-RC1/T15/D3', $questionnaire->decisionConfig->config_key);
        $this->get(route('questionnaires.show', $questionnaire))->assertSee($questionnaire->publicUrl());
    }

    public function test_reopening_keeps_the_version_that_was_locked(): void
    {
        $questionnaire = Questionnaire::factory()->open()->create();
        $lockedVersionId = $questionnaire->instrument_version_id;
        $this->actingAs($questionnaire->owner)->put(route('questionnaires.status', $questionnaire), ['status' => 'closed']);
        $this->assertNotNull($questionnaire->fresh()->closed_at);
        InstrumentVersion::active()->copyAs('2.1')->release();

        $this->put(route('questionnaires.status', $questionnaire), ['status' => 'active'])->assertSessionHasNoErrors();

        $questionnaire->refresh();
        $this->assertSame($lockedVersionId, $questionnaire->instrument_version_id);
        $this->assertNull($questionnaire->closed_at);
    }

    public function test_student_questionnaire_needs_a_permission_note_before_activation(): void
    {
        $questionnaire = Questionnaire::factory()->create(['audience' => Audience::Student]);
        $this->actingAs($questionnaire->owner);

        $this->put(route('questionnaires.status', $questionnaire), ['status' => 'active'])->assertSessionHasErrors('status');
        $questionnaire->update(['permission_note' => 'Surat izin 12/2027']);
        $this->put(route('questionnaires.status', $questionnaire), ['status' => 'active'])->assertSessionHasNoErrors();
    }

    public function test_invalid_status_changes_are_refused(): void
    {
        $questionnaire = Questionnaire::factory()->create();

        $this->actingAs($questionnaire->owner)
            ->put(route('questionnaires.status', $questionnaire), ['status' => 'archived'])
            ->assertSessionHasErrors('status');
    }

    public function test_context_is_locked_once_real_answers_exist(): void
    {
        $session = ResponseSession::factory()->identified()->submitted()->create();
        $questionnaire = $session->questionnaire;
        $institutionId = $questionnaire->institution_id;

        $this->actingAs($questionnaire->owner)
            ->put(route('questionnaires.update', $questionnaire), $this->formData(['title' => 'Judul baru', 'audience' => 'siswa', 'groups' => "Kelas A\nKelas B"]))
            ->assertSessionHasNoErrors();

        $questionnaire->refresh();
        $this->assertSame('Judul baru', $questionnaire->title);
        $this->assertSame($institutionId, $questionnaire->institution_id);
        $this->assertSame(Audience::UniversityStudent, $questionnaire->audience);
        $this->assertSame(Cohort::Pilot, $questionnaire->cohort);
        $this->assertCount(2, $questionnaire->groups);
    }

    public function test_used_group_cannot_be_removed(): void
    {
        $questionnaire = ResponseSession::factory()->identified()->submitted()->create()->questionnaire;

        $this->actingAs($questionnaire->owner)
            ->put(route('questionnaires.update', $questionnaire), $this->formData(['groups' => 'Kelas B']))
            ->assertSessionHasErrors('groups');

        $this->assertSame(['Kelas A'], $questionnaire->groups()->pluck('name')->all());
    }

    public function test_questionnaire_with_answers_cannot_be_deleted(): void
    {
        $questionnaire = ResponseSession::factory()->identified()->submitted()->create()->questionnaire;

        $this->actingAs($questionnaire->owner)->delete(route('questionnaires.destroy', $questionnaire))->assertForbidden();
        $this->assertModelExists($questionnaire);
    }

    public function test_questionnaire_with_only_test_data_can_be_deleted(): void
    {
        $session = ResponseSession::factory()->identified()->submitted()->create(['is_test' => true]);

        $this->actingAs($session->questionnaire->owner)->delete(route('questionnaires.destroy', $session->questionnaire))->assertRedirect();

        $this->assertModelMissing($session->questionnaire);
        $this->assertDatabaseEmpty('participants');
    }

    public function test_researchers_cannot_reach_each_others_questionnaires(): void
    {
        $questionnaire = Questionnaire::factory()->create();
        $this->actingAs(User::factory()->create());

        $this->get(route('questionnaires.index'))->assertDontSee($questionnaire->title);
        $this->get(route('questionnaires.show', $questionnaire))->assertForbidden();
        $this->get(route('questionnaires.report', $questionnaire))->assertForbidden();
        $this->put(route('questionnaires.update', $questionnaire), $this->formData())->assertForbidden();
        $this->put(route('questionnaires.status', $questionnaire), ['status' => 'active'])->assertForbidden();
        $this->post(route('questionnaires.trial', $questionnaire))->assertForbidden();
        $this->post(route('questionnaires.members.store', $questionnaire), ['email' => 'a@example.com'])->assertForbidden();
        $this->delete(route('questionnaires.destroy', $questionnaire))->assertForbidden();
    }

    public function test_invited_member_can_manage_but_not_change_the_team_or_delete(): void
    {
        $questionnaire = Questionnaire::factory()->create();
        $member = User::factory()->create();

        $this->actingAs($questionnaire->owner)
            ->post(route('questionnaires.members.store', $questionnaire), ['email' => strtoupper($member->email)])
            ->assertSessionHasNoErrors();

        $this->actingAs($member);
        $this->get(route('questionnaires.edit', $questionnaire))->assertOk();
        $this->get(route('questionnaires.show', $questionnaire))->assertOk()->assertDontSee('Undang peneliti lain');
        $this->delete(route('questionnaires.members.destroy', [$questionnaire, $member]))->assertForbidden();
        $this->delete(route('questionnaires.destroy', $questionnaire))->assertForbidden();

        $this->actingAs($questionnaire->owner)->delete(route('questionnaires.members.destroy', [$questionnaire, $member]));
        $this->actingAs($member)->get(route('questionnaires.show', $questionnaire))->assertForbidden();
    }

    public function test_unapproved_or_unknown_people_cannot_be_invited(): void
    {
        $questionnaire = Questionnaire::factory()->create();
        $pending = User::factory()->pendingApproval()->create();
        $this->actingAs($questionnaire->owner);

        foreach ([$pending->email, 'tidakada@example.com', $questionnaire->owner->email] as $email) {
            $this->post(route('questionnaires.members.store', $questionnaire), ['email' => $email])->assertSessionHasErrors('email');
        }

        $this->assertDatabaseEmpty('questionnaire_user');
    }

    public function test_qr_code_is_available_to_the_team_while_active(): void
    {
        $questionnaire = Questionnaire::factory()->open()->create();
        $this->actingAs($questionnaire->owner);

        $this->get(route('questionnaires.show', $questionnaire))->assertSee('data:image/svg+xml;base64,', false);
        $this->get(route('questionnaires.qr', $questionnaire))->assertOk()->assertSee($questionnaire->publicUrl());
        $download = $this->get(route('questionnaires.qr.download', $questionnaire))->assertDownload("qr-{$questionnaire->code}.svg");
        $this->assertStringContainsString('<svg', $download->streamedContent());

        $this->actingAs(User::factory()->create())->get(route('questionnaires.qr', $questionnaire))->assertForbidden();
    }

    public function test_draft_has_no_qr_code(): void
    {
        $questionnaire = Questionnaire::factory()->create();
        $this->actingAs($questionnaire->owner);

        $this->get(route('questionnaires.show', $questionnaire))->assertDontSee('data:image/svg+xml', false);
        $this->get(route('questionnaires.qr', $questionnaire))->assertNotFound();
        $this->get(route('questionnaires.qr.download', $questionnaire))->assertNotFound();
    }

    public function test_report_counts_only_consenting_real_submissions_and_shows_no_identity(): void
    {
        $questionnaire = Questionnaire::factory()->open()->create();
        ResponseSession::factory()->for($questionnaire)->identified(['name' => 'Nama Rahasia'])->submitted()->create();
        ResponseSession::factory()->for($questionnaire)->declined()->submitted()->create();
        ResponseSession::factory()->for($questionnaire)->identified()->submitted()->create(['is_test' => true]);

        $this->actingAs($questionnaire->owner)
            ->get(route('questionnaires.report', $questionnaire))
            ->assertOk()
            ->assertViewHas('summary', fn ($summary): bool => $summary->total === 1 && $summary->averages[0]['average'] === 18.0)
            ->assertDontSee('Nama Rahasia');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function formData(array $overrides = []): array
    {
        return [
            'title' => 'Preferensi belajar',
            'institution_id' => Institution::factory()->create()->id,
            'audience' => 'mahasiswa',
            'cohort' => 'pilot',
            'groups' => 'Kelas A',
            ...$overrides,
        ];
    }
}
