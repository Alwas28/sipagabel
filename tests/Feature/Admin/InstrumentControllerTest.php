<?php

namespace Tests\Feature\Admin;

use App\Enums\Permission;
use App\Enums\VersionStatus;
use App\Models\DecisionConfig;
use App\Models\InstrumentVersion;
use App\Models\ResponseSession;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InstrumentControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_draft_is_copied_edited_and_released_without_touching_old_data(): void
    {
        $session = ResponseSession::factory()->identified()->submitted()->create();
        $old = InstrumentVersion::active();
        $oldText = $old->items->first()->text;
        $this->actingAs(User::factory()->admin()->create());

        $this->post(route('admin.instruments.store'), ['version' => '2.1'])->assertSessionHasNoErrors();
        $draft = InstrumentVersion::where('version', '2.1')->sole();
        $this->put(route('admin.instruments.update', $draft), ['texts' => $this->texts($draft, ['I01' => 'Pernyataan baru.'])])->assertSessionHasNoErrors();
        $this->post(route('admin.instruments.release', $draft))->assertRedirect();

        $draft->refresh();
        $this->assertTrue($draft->is(InstrumentVersion::active()));
        $this->assertSame('Pernyataan baru.', $draft->items->first()->text);
        $this->assertSame($draft->calculateChecksum(), $draft->checksum);
        $this->assertFalse($draft->acceptsMainData());
        $this->assertSame(VersionStatus::Retired, $old->fresh()->status);
        $this->assertSame($oldText, $old->fresh()->items->first()->text);
        $this->get(route('result.show', $session->result_token))->assertSee($oldText)->assertDontSee('Pernyataan baru.');
    }

    public function test_released_version_cannot_be_changed_or_deleted(): void
    {
        $version = InstrumentVersion::active();
        $this->actingAs(User::factory()->admin()->create());

        $this->put(route('admin.instruments.update', $version), ['texts' => $this->texts($version, ['I01' => 'X'])])->assertForbidden();
        $this->post(route('admin.instruments.release', $version))->assertForbidden();
        $this->delete(route('admin.instruments.destroy', $version))->assertForbidden();
        $this->assertNotSame('X', $version->fresh()->items->first()->text);
    }

    public function test_draft_statements_must_be_filled_and_distinct(): void
    {
        $draft = InstrumentVersion::active()->copyAs('2.1');
        $this->actingAs(User::factory()->admin()->create());

        $this->put(route('admin.instruments.update', $draft), ['texts' => $this->texts($draft, ['I01' => ''])])->assertSessionHasErrors('texts.I01');
        $this->put(route('admin.instruments.update', $draft), ['texts' => $this->texts($draft, ['I01' => 'Sama', 'I02' => 'sama'])])->assertSessionHasErrors('texts.I01');
    }

    public function test_only_an_admin_opens_main_data(): void
    {
        $version = InstrumentVersion::active();
        $manager = User::factory()->for(Role::factory()->granting(Permission::ManageInstruments)->create())->create();

        $this->actingAs($manager)->get(route('admin.instruments.show', $version))->assertOk()->assertDontSee('Buka data utama');
        $this->put(route('admin.instruments.main-data', $version), ['open' => 1])->assertForbidden();

        $this->actingAs(User::factory()->admin()->create())->put(route('admin.instruments.main-data', $version), ['open' => 1])->assertSessionHasNoErrors();
        $this->assertTrue($version->fresh()->acceptsMainData());
        $this->assertDatabaseHas('audit_logs', ['event' => 'instrument.main']);
        $this->put(route('admin.instruments.main-data', $version), ['open' => 0]);
        $this->assertFalse($version->fresh()->acceptsMainData());
    }

    public function test_new_parameters_are_used_only_after_activation(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->post(route('admin.decision-configs.store'), ['threshold' => 16, 'tolerance' => 2, 'note' => 'Hasil pilot'])->assertSessionHasNoErrors();
        $this->assertSame(15, DecisionConfig::active()->threshold);

        $this->post(route('admin.decision-configs.activate', DecisionConfig::where('config_key', '2.0-RC1/T16/D2')->sole()));

        $active = DecisionConfig::active();
        $this->assertSame([16, 2, $admin->id], [$active->threshold, $active->tolerance, $active->approved_by]);
        $this->assertSame(1, DecisionConfig::where('status', VersionStatus::Active)->count());
    }

    public function test_out_of_range_or_repeated_parameters_are_refused(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        foreach ([['threshold' => 5, 'tolerance' => 3], ['threshold' => 25, 'tolerance' => 3], ['threshold' => 15, 'tolerance' => 3]] as $parameters) {
            $this->post(route('admin.decision-configs.store'), [...$parameters, 'note' => 'Uji'])->assertSessionHasErrors('threshold');
        }

        $this->assertSame(1, DecisionConfig::count());
    }

    public function test_researcher_cannot_manage_instruments(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post(route('admin.instruments.store'), ['version' => '2.1'])->assertForbidden();
        $this->post(route('admin.decision-configs.store'), ['threshold' => 16, 'tolerance' => 2, 'note' => 'x'])->assertForbidden();
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function texts(InstrumentVersion $version, array $overrides): array
    {
        return [...$version->items->pluck('text', 'item_key')->all(), ...$overrides];
    }
}
