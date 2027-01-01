<?php

namespace Tests\Feature;

use App\Models\Institution;
use App\Models\Questionnaire;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InstitutionControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_researcher_can_add_an_institution_with_normalized_spacing(): void
    {
        $researcher = User::factory()->create();

        $this->actingAs($researcher)
            ->post(route('institutions.store'), ['name' => '  SMA  Negeri 2 ', 'city' => 'Kendari', 'type' => 'sekolah'])
            ->assertRedirect(route('institutions.index'));

        $this->assertDatabaseHas('institutions', ['name' => 'SMA Negeri 2', 'city' => 'Kendari', 'created_by' => $researcher->id]);
    }

    public function test_same_name_is_rejected_only_within_the_same_city(): void
    {
        Institution::factory()->create(['name' => 'SMA Negeri 2', 'city' => 'Kendari']);
        $this->actingAs(User::factory()->create());

        $this->post(route('institutions.store'), ['name' => 'SMA Negeri 2', 'city' => 'Kendari', 'type' => 'sekolah'])->assertSessionHasErrors('name');
        $this->post(route('institutions.store'), ['name' => 'SMA Negeri 2', 'city' => 'Baubau', 'type' => 'sekolah'])->assertSessionHasNoErrors();
    }

    public function test_researcher_cannot_change_merge_or_delete_institutions(): void
    {
        [$institution, $target] = Institution::factory()->count(2)->create();
        $this->actingAs(User::factory()->create());

        $this->get(route('institutions.edit', $institution))->assertForbidden();
        $this->put(route('institutions.update', $institution), ['name' => 'X', 'city' => '', 'type' => 'sekolah'])->assertForbidden();
        $this->post(route('institutions.merge', $institution), ['target_id' => $target->id])->assertForbidden();
        $this->delete(route('institutions.destroy', $institution))->assertForbidden();
    }

    public function test_admin_merges_a_duplicate_without_losing_questionnaires(): void
    {
        [$duplicate, $target] = Institution::factory()->count(2)->create();
        $questionnaire = Questionnaire::factory()->for($duplicate)->create();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('institutions.merge', $duplicate), ['target_id' => $target->id])
            ->assertSessionHasNoErrors();

        $this->assertSame($target->id, $questionnaire->fresh()->institution_id);
        $this->assertModelMissing($duplicate);
        $this->assertDatabaseHas('audit_logs', ['event' => 'institution.merged']);
    }

    public function test_institution_cannot_be_merged_into_itself(): void
    {
        $institution = Institution::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('institutions.merge', $institution), ['target_id' => $institution->id])
            ->assertSessionHasErrors('target_id');

        $this->assertModelExists($institution);
    }

    public function test_only_unused_institutions_can_be_deleted(): void
    {
        [$used, $unused] = Institution::factory()->count(2)->create();
        Questionnaire::factory()->for($used)->create();
        $this->actingAs(User::factory()->admin()->create());

        $this->delete(route('institutions.destroy', $used))->assertForbidden();
        $this->delete(route('institutions.destroy', $unused))->assertRedirect();

        $this->assertModelExists($used);
        $this->assertModelMissing($unused);
    }

    public function test_search_filters_by_name(): void
    {
        Institution::factory()->create(['name' => 'SMK Pelita']);
        Institution::factory()->create(['name' => 'Universitas Samudra']);

        $this->actingAs(User::factory()->create())
            ->get(route('institutions.index', ['cari' => 'pelita']))
            ->assertSee('SMK Pelita')
            ->assertDontSee('Universitas Samudra');
    }

    public function test_role_without_the_permission_is_refused(): void
    {
        $this->actingAs(User::factory()->for(Role::factory()->create())->create());

        $this->get(route('institutions.index'))->assertForbidden();
        $this->post(route('institutions.store'), ['name' => 'X', 'city' => '', 'type' => 'sekolah'])->assertForbidden();
    }
}
