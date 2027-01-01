<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\LegacyResponse;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArchiveControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('app:import-legacy', ['path' => base_path('tests/Fixtures/legacy.sql')])->assertSuccessful();
    }

    public function test_import_reads_every_row_and_can_be_repeated(): void
    {
        $this->artisan('app:import-legacy', ['path' => base_path('tests/Fixtures/legacy.sql')])->assertSuccessful();

        $this->assertDatabaseCount('legacy_questionnaires', 2);
        $this->assertDatabaseCount('legacy_responses', 4);
        $this->assertSame("Nur'aini, S.Pd (B)", LegacyResponse::find(1)->name);
        $this->assertSame([1, 2, 1, 1], LegacyResponse::orderBy('id')->pluck('fill_order')->all());
        $this->assertSame([false, false, true, false], LegacyResponse::orderBy('id')->pluck('is_tie')->all());
        $this->assertSame(['Visual', 'Auditori', 'Visual', 'Kinestetik'], LegacyResponse::orderBy('id')->pluck('category')->all());
    }

    public function test_import_refuses_an_unreadable_file(): void
    {
        $this->artisan('app:import-legacy', ['path' => base_path('composer.json')])->assertFailed();
        $this->artisan('app:import-legacy', ['path' => base_path('tidak-ada.sql')])->assertFailed();
    }

    public function test_identity_is_hidden_until_requested_and_logged(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->get(route('archive.index'))->assertOk()->assertSee('SMA Contoh')->assertDontSee('Budi Contoh');
        $this->assertDatabaseEmpty('audit_logs');
        $this->get(route('archive.index', ['identitas' => 1, 'cari' => 'budi']))->assertSee('Budi Contoh')->assertDontSee('Citra Contoh');
        $this->assertDatabaseHas('audit_logs', ['event' => 'archive.identity']);
    }

    public function test_filters(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $ids = fn (array $query): array => $this->get(route('archive.index', $query))->viewData('responses')->pluck('id')->sort()->values()->all();

        $this->assertSame([1, 3, 4], $ids(['pertama' => 1]));
        $this->assertSame([1, 3], $ids(['kategori' => 'Visual']));
        $this->assertSame([4], $ids(['kuesioner' => 17]));
    }

    public function test_export_has_no_identity_and_is_logged(): void
    {
        $content = $this->actingAs(User::factory()->admin()->create())
            ->post(route('archive.export', ['pertama' => 1]), ['format' => 'csv-titik-koma'])
            ->assertDownload()
            ->streamedContent();

        $this->assertCount(4, explode("\n", trim($content)));
        $this->assertStringContainsString('1;1.0;"SMA Contoh";A;A', $content);
        $this->assertStringNotContainsString('Budi', $content);
        $this->assertStringNotContainsString('example.com', $content);
        $this->assertSame(3, AuditLog::where('event', 'archive.exported')->sole()->details['jumlah']);
    }

    public function test_researcher_without_access_cannot_export(): void
    {
        $this->actingAs(User::factory()->create())->post(route('archive.export'), ['format' => 'csv-titik-koma'])->assertForbidden();
    }
}
