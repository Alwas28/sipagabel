<?php

namespace Tests\Feature;

use App\Models\InstrumentVersion;
use App\Models\Questionnaire;
use App\Models\ResponseSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use OpenSpout\Reader\XLSX\Reader;
use Tests\TestCase;

class ExportControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_file_has_the_specified_columns_and_no_identity(): void
    {
        $session = ResponseSession::factory()->identified(['name' => 'Siti Aminah', 'student_number' => '2101001', 'email' => 'siti@example.com'])->submitted(4, 3, 1)->create();

        $response = $this->actingAs($session->questionnaire->owner)->post(route('exports.store'), $this->choices());
        $content = $response->assertOk()->assertDownload()->streamedContent();

        $this->assertStringStartsWith("\u{FEFF}session_code,", $content);
        $rows = $this->parse($content);
        $this->assertCount(1, $rows);
        $row = $rows[0];
        $this->assertSame($session->code, $row['session_code']);
        $this->assertSame(
            ['pilot', '0', '2.0-RC1', '2.0-RC1', '2.0-RC1/T15/D3', '15', '3', '24', '18', '6', 'V', 'R22', '0'],
            array_map(fn (string $column): string => $row[$column], ['cohort', 'is_test', 'instrument_version', 'rules_version', 'config_id', 'T', 'D', 'score_V', 'score_A', 'score_K', 'H', 'terminal_rule', 'uniform_flag']),
        );

        foreach ($session->responses()->with('item')->get() as $answer) {
            $this->assertSame((string) $answer->value, $row[$answer->item->item_key]);
        }

        foreach (['Siti Aminah', '2101001', 'siti@example.com', 'Kelas A'] as $identity) {
            $this->assertStringNotContainsString($identity, $content);
        }
    }

    public function test_excel_file_holds_the_same_rows_with_numbers_as_numbers(): void
    {
        $session = ResponseSession::factory()->identified(['name' => 'Siti Aminah'])->submitted(4, 3, 1)->create();
        $this->actingAs($session->questionnaire->owner);

        $csv = $this->parse($this->post(route('exports.store'), $this->choices())->streamedContent())[0];
        $response = $this->post(route('exports.store'), $this->choices(['format' => 'xlsx']))->assertOk();
        $this->assertStringEndsWith('.xlsx', $response->headers->get('Content-Disposition'));
        [$header, $row] = $this->readExcel($response->streamedContent());

        $this->assertSame(array_keys($csv), $header);
        $this->assertSame(array_values($csv), array_map(strval(...), $row));
        $this->assertSame(24, $row[array_search('score_V', $header, true)]);
        $this->assertNotContains('Siti Aminah', $row);
    }

    public function test_unknown_format_is_refused(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('exports.store'), $this->choices(['format' => 'pdf']))
            ->assertSessionHasErrors('format');
    }

    public function test_only_current_consenting_real_data_is_exported(): void
    {
        $questionnaire = Questionnaire::factory()->open()->create();
        $included = ResponseSession::factory()->for($questionnaire)->identified()->submitted()->create();
        ResponseSession::factory()->for($questionnaire)->declined()->submitted()->create();
        ResponseSession::factory()->for($questionnaire)->identified()->submitted()->create(['is_test' => true]);
        ResponseSession::factory()->for($questionnaire)->identified()->create();
        ResponseSession::factory()->for($questionnaire)->identified()->submitted()->create()->forceFill(['superseded_at' => now()])->save();
        ResponseSession::factory()->for($questionnaire)->identified()->submitted()->create(['cohort' => 'main']);

        $rows = $this->parse($this->actingAs($questionnaire->owner)->post(route('exports.store'), $this->choices())->streamedContent());

        $this->assertSame([$included->code], array_column($rows, 'session_code'));
        $this->assertDatabaseHas('audit_logs', ['event' => 'export.created', 'user_id' => $questionnaire->owner_id]);
    }

    public function test_researcher_cannot_export_data_of_others(): void
    {
        $session = ResponseSession::factory()->identified()->submitted()->create();
        $this->actingAs(User::factory()->create());

        $this->post(route('exports.store'), $this->choices())->assertSessionHasErrors('cohort');
        $this->post(route('exports.store'), $this->choices(['questionnaire_id' => $session->questionnaire_id]))->assertSessionHasErrors('questionnaire_id');
        $this->assertDatabaseEmpty('audit_logs');
    }

    public function test_test_cohort_cannot_be_exported(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('exports.store'), $this->choices(['cohort' => 'test']))
            ->assertSessionHasErrors('cohort');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function choices(array $overrides = []): array
    {
        return ['instrument_version_id' => InstrumentVersion::active()->id, 'cohort' => 'pilot', 'format' => 'csv-koma', ...$overrides];
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    private function readExcel(string $content): array
    {
        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        file_put_contents($path, $content);
        $reader = new Reader;
        $reader->open($path);
        $rows = [];

        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $rows[] = $row->toArray();
            }
        }

        $reader->close();
        unlink($path);

        return $rows;
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function parse(string $content): array
    {
        $lines = array_map(fn (string $line): array => str_getcsv($line, escape: ''), explode("\n", trim(substr($content, 3))));
        $header = array_shift($lines);

        return array_map(fn (array $line): array => array_combine($header, $line), $lines);
    }
}
