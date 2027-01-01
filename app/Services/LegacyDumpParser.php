<?php

namespace App\Services;

use RuntimeException;

/**
 * Reads the questionnaires and answers from a phpMyAdmin dump of the version 1.0 database.
 */
final class LegacyDumpParser
{
    private const TEXT = "'((?:[^'\\\\]|\\\\.|'')*)'";

    private const CATEGORIES = [1 => 'Visual', 2 => 'Auditori', 3 => 'Kinestetik'];

    /**
     * @return array<int, array{id: int, name: string, description: string, created_at: string|null}>
     */
    public function questionnaires(string $sql): array
    {
        $text = self::TEXT;
        $time = "(?:'([^']*)'|NULL)";
        $rows = $this->match('jenis_kuesioner', "/^\((\d+), {$text}, (?:{$text}|NULL), \d+, {$time}, {$time}\)[,;]/m", $sql);

        return array_map(fn (array $row): array => [
            'id' => (int) $row[1],
            'name' => $this->unquote($row[2]),
            'description' => $this->unquote($row[3] ?? ''),
            'created_at' => ($row[4] ?? '') ?: null,
        ], $rows);
    }

    /**
     * Answers are stored as 19 letters; fill_order counts how often a person filled the same questionnaire.
     *
     * @return array<int, array<string, mixed>>
     */
    public function responses(string $sql): array
    {
        $text = self::TEXT;
        $time = "(?:'([^']*)'|NULL)";
        $rows = $this->match('jawaban_kuesioner', "/^\((\d+), {$text}, {$text}, {$text}, (\d+), ((?:'[ABC]', ){19})(\d+), (\d+), {$time}, {$time}\)[,;]/m", $sql);
        $fills = [];

        return collect($rows)->sortBy(fn (array $row): int => (int) $row[1])->map(function (array $row) use (&$fills): array {
            $answers = preg_replace('/[^ABC]/', '', $row[6]);
            $counts = array_count_values(str_split($answers));
            $studentNumber = trim($this->unquote($row[3]));
            $person = $row[8].':'.mb_strtoupper(preg_replace('/\s+/', '', $studentNumber));
            $fills[$person] = ($fills[$person] ?? 0) + 1;

            return [
                'id' => (int) $row[1],
                'legacy_questionnaire_id' => (int) $row[8],
                'name' => trim($this->unquote($row[2])),
                'student_number' => $studentNumber,
                'email' => trim($this->unquote($row[4])),
                'age' => (int) $row[5],
                'answers' => $answers,
                'category' => self::CATEGORIES[(int) $row[7]] ?? throw new RuntimeException("Kategori baris {$row[1]} tidak dikenal."),
                'is_tie' => count(array_keys($counts, max($counts), true)) > 1,
                'fill_order' => $fills[$person],
                'submitted_at' => ($row[9] ?? '') ?: null,
            ];
        })->values()->all();
    }

    /**
     * Match every row of a table, failing loudly when a row has an unexpected shape.
     *
     * @return array<int, array<int, string>>
     */
    private function match(string $table, string $pattern, string $sql): array
    {
        $matches = [];
        $expected = 0;
        preg_match_all("/^INSERT INTO `{$table}` [^\n]*VALUES\s*\n(.*?\);)\s*$/ms", str_replace("\r\n", "\n", $sql), $blocks);

        foreach ($blocks[1] as $block) {
            $expected += preg_match_all('/^\(\d+, /m', $block);
            preg_match_all($pattern, $block, $rows, PREG_SET_ORDER);
            array_push($matches, ...$rows);
        }

        if ($expected === 0 || count($matches) !== $expected) {
            throw new RuntimeException('Tabel '.$table.': '.count($matches)." dari {$expected} baris terbaca.");
        }

        return $matches;
    }

    private function unquote(string $value): string
    {
        return strtr($value, ["''" => "'", "\\'" => "'", '\\"' => '"', '\\\\' => '\\', '\\n' => "\n", '\\r' => "\r"]);
    }
}
