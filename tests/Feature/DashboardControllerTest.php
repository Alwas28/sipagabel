<?php

namespace Tests\Feature;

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

    public function test_role_without_research_access_sees_no_numbers(): void
    {
        $this->actingAs(User::factory()->for(Role::factory()->create())->create())
            ->get(route('dashboard'))->assertOk()->assertViewHas('research', null);
    }
}
