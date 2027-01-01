<?php

namespace Tests\Feature;

use App\Enums\Permission;
use App\Models\AuditLog;
use App\Models\Questionnaire;
use App\Models\ResponseSession;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RespondentControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_list_hides_identity_until_it_is_requested_and_logged(): void
    {
        $session = ResponseSession::factory()->identified(['name' => 'Siti Aminah', 'student_number' => '2101001'])->submitted()->create();
        $this->actingAs($session->questionnaire->owner);

        $this->get(route('respondents.index', ['kuesioner' => $session->questionnaire_id]))
            ->assertOk()->assertSee($session->code)->assertDontSee('Siti Aminah')->assertDontSee('2101001');
        $this->assertSame(0, AuditLog::where('event', 'identity.viewed')->count());

        $this->get(route('respondents.index', ['kuesioner' => $session->questionnaire_id, 'identitas' => 1]))->assertOk()->assertSee('Siti Aminah')->assertSee('2101001');
        $this->get(route('respondents.show', [$session, 'identitas' => 1]))->assertOk()->assertSee('Siti Aminah');

        $logs = AuditLog::where('event', 'identity.viewed')->get();
        $this->assertCount(2, $logs);
        $this->assertStringNotContainsString('Siti', $logs->toJson());
    }

    public function test_others_data_is_visible_only_with_the_extra_permission_and_never_with_identity(): void
    {
        $session = ResponseSession::factory()->identified(['name' => 'Siti Aminah'])->submitted()->create();

        $this->actingAs(User::factory()->create());
        $this->get(route('respondents.index'))->assertOk()->assertDontSee($session->code);
        $this->get(route('respondents.index', ['kuesioner' => $session->questionnaire_id]))->assertNotFound();
        $this->get(route('respondents.show', $session))->assertForbidden();

        $this->actingAs(User::factory()->for(Role::factory()->granting(Permission::ViewRespondents, Permission::ViewAllData)->create())->create());
        $this->get(route('respondents.index'))->assertOk()->assertSee($session->code);
        $this->get(route('respondents.show', $session))->assertOk()->assertDontSee('Siti Aminah');
        $this->get(route('respondents.index', ['kuesioner' => $session->questionnaire_id, 'identitas' => 1]))->assertForbidden();
        $this->get(route('respondents.show', [$session, 'identitas' => 1]))->assertForbidden();
        $this->post(route('respondents.reopen', $session))->assertForbidden();
        $this->assertDatabaseEmpty('audit_logs');
    }

    public function test_identity_of_all_questionnaires_at_once_is_refused(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get(route('respondents.index', ['identitas' => 1]))->assertForbidden();
    }

    public function test_search_works_only_while_identity_is_shown(): void
    {
        $questionnaire = Questionnaire::factory()->open()->create();
        $siti = ResponseSession::factory()->for($questionnaire)->identified(['name' => 'Siti Aminah'])->submitted()->create();
        $budi = ResponseSession::factory()->for($questionnaire)->identified(['name' => 'Budi'])->submitted()->create();
        $this->actingAs($questionnaire->owner);

        $this->get(route('respondents.index', ['kuesioner' => $questionnaire->id, 'identitas' => 1, 'cari' => 'siti']))->assertSee('Siti Aminah')->assertDontSee('Budi');
        $this->get(route('respondents.index', ['kuesioner' => $questionnaire->id, 'cari' => 'siti']))->assertSee($siti->code)->assertSee($budi->code);
    }

    public function test_filters_and_test_data(): void
    {
        $questionnaire = Questionnaire::factory()->open()->create();
        $visual = ResponseSession::factory()->for($questionnaire)->identified()->submitted(4, 1, 1)->create();
        $even = ResponseSession::factory()->for($questionnaire)->identified()->submitted(4, 4, 4)->create();
        $test = ResponseSession::factory()->for($questionnaire)->identified()->submitted()->create(['is_test' => true, 'cohort' => 'test']);
        $unfinished = ResponseSession::factory()->for($questionnaire)->identified()->create();
        $this->actingAs($questionnaire->owner);

        $this->get(route('respondents.index'))->assertSee($visual->code)->assertSee($even->code)->assertDontSee($test->code)->assertDontSee($unfinished->code);
        $this->get(route('respondents.index', ['profil' => 'R22']))->assertSee($visual->code)->assertDontSee($even->code);
        $this->get(route('respondents.index', ['data' => 'test']))->assertSee($test->code)->assertDontSee($visual->code);
    }

    public function test_detail_shows_scores_and_the_basis_of_the_result(): void
    {
        $session = ResponseSession::factory()->identified()->submitted(4, 2, 1)->create();

        $this->actingAs($session->questionnaire->owner)
            ->get(route('respondents.show', $session))
            ->assertOk()
            ->assertSee('24 / 24')->assertSee('12 / 24')->assertSee('6 / 24')
            ->assertSee('T = 15')->assertSee('R22')
            ->assertSee($session->instrumentVersion->items->first()->text);
    }

    public function test_reopening_keeps_old_answers_and_lets_the_person_fill_again(): void
    {
        $session = ResponseSession::factory()->identified(['student_number' => '123'])->submitted()->create();
        $questionnaire = $session->questionnaire;

        $this->actingAs($questionnaire->owner)->post(route('respondents.reopen', $session))->assertSessionHas('status');

        $session->refresh();
        $this->assertNotNull($session->superseded_at);
        $this->assertSame($questionnaire->owner_id, $session->superseded_by);
        $this->assertSame(18, $session->responses()->count());
        $this->assertSame(0, ResponseSession::counted()->count());
        $this->assertDatabaseHas('audit_logs', ['event' => 'session.reopened', 'response_session_id' => $session->id]);

        ResponseSession::factory()->for($questionnaire)->identified(['student_number' => '123'])->submitted()->create();
        $this->assertSame(1, ResponseSession::counted()->count());
        $this->post(route('respondents.reopen', $session))->assertConflict();
    }
}
