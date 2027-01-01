<?php

namespace Database\Seeders;

use App\Enums\Audience;
use App\Enums\Cohort;
use App\Enums\InstitutionType;
use App\Models\Institution;
use App\Models\InstrumentVersion;
use App\Models\Questionnaire;
use App\Models\ResponseSession;
use App\Models\User;
use App\Services\SubmitResponses;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use RuntimeException;

/**
 * Made-up answers for trying out the dashboard. Only runs in the separate demo environment (.env.demo).
 */
class DemoSeeder extends Seeder
{
    /**
     * Typical answer (1-4) per modality and how often each pattern occurs.
     */
    private const PATTERNS = [
        ['weight' => 24, 'V' => 3.5, 'A' => 2.2, 'K' => 2.3],
        ['weight' => 11, 'V' => 2.2, 'A' => 3.4, 'K' => 2.2],
        ['weight' => 18, 'V' => 2.3, 'A' => 2.1, 'K' => 3.5],
        ['weight' => 14, 'V' => 3.4, 'A' => 2.1, 'K' => 3.4],
        ['weight' => 8, 'V' => 3.3, 'A' => 3.3, 'K' => 2.1],
        ['weight' => 15, 'V' => 3.2, 'A' => 3.2, 'K' => 3.2],
        ['weight' => 10, 'V' => 1.9, 'A' => 1.9, 'K' => 1.9],
    ];

    public function run(): void
    {
        if (! app()->environment('demo')) {
            throw new RuntimeException('Data contoh hanya boleh dibuat di lingkungan demo: tambahkan --env=demo.');
        }

        fake()->seed(2026);
        mt_srand(2026);

        User::factory()->admin()->create(['name' => 'Admin Contoh', 'email' => 'admin@example.com']);
        $researcher = User::factory()->create(['name' => 'Peneliti Contoh', 'email' => 'peneliti@example.com']);
        InstrumentVersion::active()->forceFill(['main_opened_at' => now()])->save();

        $campus = Institution::factory()->create(['name' => 'Universitas Contoh', 'type' => InstitutionType::University]);
        $school = Institution::factory()->create(['name' => 'SMA Negeri Contoh']);

        $this->questionnaire($researcher, $campus, 'Pilot mahasiswa (contoh)', Audience::UniversityStudent, Cohort::Pilot, ['Angkatan 2024', 'Angkatan 2025'], 70);
        $this->questionnaire($researcher, $school, 'Pilot siswa kelas XI (contoh)', Audience::Student, Cohort::Pilot, ['XI IPA 1', 'XI IPA 2', 'XI IPS 1'], 50);
        $this->questionnaire($researcher, $campus, 'Data utama mahasiswa (contoh)', Audience::UniversityStudent, Cohort::Main, ['Angkatan 2024', 'Angkatan 2025'], 90);
    }

    /**
     * @param  array<int, string>  $groups
     */
    private function questionnaire(User $owner, Institution $institution, string $title, Audience $audience, Cohort $cohort, array $groups, int $respondents): void
    {
        $questionnaire = Questionnaire::factory()->open()->for($owner, 'owner')->for($institution)->create([
            'title' => $title,
            'description' => 'Kuesioner contoh dengan jawaban buatan.',
            'audience' => $audience,
            'cohort' => $cohort,
            'permission_note' => $audience === Audience::Student ? 'Surat izin contoh' : null,
        ]);
        $questionnaire->groups()->delete();
        $groupIds = $questionnaire->groups()->createMany(array_map(fn (string $name): array => ['name' => $name], $groups))->modelKeys();

        for ($number = 1; $number <= $respondents; $number++) {
            Carbon::setTestNow(now()->subMinutes(mt_rand(10, 21 * 24 * 60)));
            $session = ResponseSession::factory()->for($questionnaire)->state(['questionnaire_group_id' => $groupIds[array_rand($groupIds)]]);
            // About one in twelve respondents does not take part in the research.
            $session = $number % 12 === 0
                ? $session->declined()->create()
                : $session->identified(['age' => $audience === Audience::Student ? mt_rand(16, 17) : mt_rand(18, 22)])->create();
            $this->answer($session);
            Carbon::setTestNow();
        }
    }

    private function answer(ResponseSession $session): void
    {
        $pattern = $this->pattern();
        $responses = array_map(fn (array $item): array => [
            'item_id' => $item['item_id'],
            'value' => max(1, min(4, (int) round($pattern[$item['modality']] + mt_rand(-80, 80) / 100))),
        ], $session->instrumentVersion->scoringItems());

        app(SubmitResponses::class)->handle($session->unsetRelations(), $responses, $session->instrumentVersion->version, $session->decisionConfig->config_key);
    }

    /**
     * @return array{weight: int, V: float, A: float, K: float}
     */
    private function pattern(): array
    {
        $pick = mt_rand(1, array_sum(array_column(self::PATTERNS, 'weight')));

        foreach (self::PATTERNS as $pattern) {
            $pick -= $pattern['weight'];

            if ($pick <= 0) {
                return $pattern;
            }
        }

        return self::PATTERNS[0];
    }
}
