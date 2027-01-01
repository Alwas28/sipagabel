<?php

namespace Tests\Feature;

use App\Enums\TerminalRule;
use App\Models\Questionnaire;
use App\Models\ResponseSession;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_researcher_sees_only_own_numbers_and_consenting_profiles(): void
    {
        $questionnaire = Questionnaire::factory()->open()->create();
        ResponseSession::factory()->for($questionnaire)->identified()->submitted(4, 1, 1)->create();
        ResponseSession::factory()->for($questionnaire)->declined()->submitted()->create();
        ResponseSession::factory()->for($questionnaire)->identified()->submitted()->create(['is_test' => true]);
        ResponseSession::factory()->identified()->submitted()->create();

        $research = $this->actingAs($questionnaire->owner)->get(route('dashboard'))->assertOk()->viewData('research');

        $this->assertSame([1, 2, 2], [$research['activeCount'], $research['submissionCount'], $research['weekCount']]);
        $this->assertSame(1, $research['summary']->total);
        $this->assertSame(100.0, $research['summary']->rules[0]['percentage']);
    }

    public function test_pilot_and_main_data_are_shown_separately(): void
    {
        ResponseSession::factory()->identified()->submitted()->create();
        ResponseSession::factory()->count(2)->identified()->submitted()->create(['cohort' => 'main']);
        $this->actingAs(User::factory()->admin()->create());

        $this->assertSame(1, $this->get(route('dashboard'))->viewData('research')['summary']->total);
        $this->assertSame(2, $this->get(route('dashboard', ['data' => 'main']))->viewData('research')['summary']->total);
    }

    public function test_charts_group_results_and_count_a_mixed_preference_for_both_modalities(): void
    {
        $questionnaire = Questionnaire::factory()->open()->create();
        foreach ([[4, 1, 1], [4, 1, 1], [4, 4, 1], [4, 4, 4], [1, 1, 1]] as $values) {
            ResponseSession::factory()->for($questionnaire)->identified()->submitted(...$values)->create();
        }

        $response = $this->actingAs($questionnaire->owner)->get(route('dashboard'))->assertOk();
        $summary = $response->viewData('research')['summary'];

        $this->assertSame([2, 1, 1, 1], array_column($summary->outcomes, 'count'));
        $this->assertSame(['Visual' => 3, 'Auditori' => 1, 'Kinestetik' => 0], array_column($summary->prominent, 'count', 'label'));
        $this->assertSame([TerminalRule::SinglePreference], array_column($summary->mostFrequent(), 'rule'));
        $response->assertSee('Preferensi utama: 2 orang (40%)')->assertSee('Visual: 3 orang (60%)');
    }

    public function test_dashboard_without_data_shows_no_charts(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('dashboard'))->assertOk()->assertSee('Belum ada data.')->assertDontSee('Sebaran hasil');
    }

    public function test_role_without_research_access_sees_no_numbers(): void
    {
        $this->actingAs(User::factory()->for(Role::factory()->create())->create())
            ->get(route('dashboard'))->assertOk()->assertViewHas('research', null);
    }
}
