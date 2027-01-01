<?php

namespace Tests\Unit\Services\Scoring;

use App\Services\Scoring\InvalidResponsesException;
use App\Services\Scoring\PreferenceScorer;
use App\Services\Scoring\ScoringResult;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PreferenceScorerTest extends TestCase
{
    /**
     * SRS section 8, with T = 15 and D = 3.
     *
     * @return array<string, array{array<int, int>, array<int, int>, array<int, int>, array<int, int>, string, string, bool}>
     */
    public static function decisionFixtures(): array
    {
        $full = [4, 4, 4, 4, 4, 4];
        $low = [4, 4, 1, 1, 1, 1];
        $high = [4, 4, 4, 4, 4, 2];
        $near = [4, 4, 4, 4, 4, 1];
        $near20 = [4, 4, 4, 4, 3, 1];
        $limit = [4, 4, 4, 1, 1, 1];
        $seventeen = [4, 4, 4, 3, 1, 1];
        $fourteen = [4, 4, 3, 1, 1, 1];

        return [
            'D01' => [$full, $low, $low, [24, 12, 12], 'R22', 'V', false],
            'D02' => [$low, $full, $low, [12, 24, 12], 'R22', 'A', false],
            'D03' => [$low, $low, $full, [12, 12, 24], 'R22', 'K', false],
            'D04' => [$high, $high, $low, [22, 22, 12], 'R23', 'VA', false],
            'D05' => [$high, $low, $high, [22, 12, 22], 'R23', 'VK', false],
            'D06' => [$low, $high, $high, [12, 22, 22], 'R23', 'AK', false],
            'D07' => [$near, $near20, $near, [21, 20, 21], 'R24', 'VAK', false],
            'D08' => [$fourteen, [4, 4, 2, 1, 1, 1], $low, [14, 13, 12], 'R21', '', false],
            'D09' => [$limit, $low, $low, [15, 12, 12], 'R22', 'V', false],
            'D10' => [$full, $near, $low, [24, 21, 12], 'R23', 'VA', false],
            'D11' => [$full, $near20, $low, [24, 20, 12], 'R22', 'V', false],
            'D12' => [$seventeen, $fourteen, $seventeen, [17, 14, 17], 'R23', 'VK', false],
            'D13' => [$limit, $limit, $limit, [15, 15, 15], 'R24', 'VAK', false],
            'D14' => [array_fill(0, 6, 1), array_fill(0, 6, 1), array_fill(0, 6, 1), [6, 6, 6], 'R21', '', true],
            'D15' => [array_fill(0, 6, 2), array_fill(0, 6, 2), array_fill(0, 6, 2), [12, 12, 12], 'R21', '', true],
            'D16' => [array_fill(0, 6, 3), array_fill(0, 6, 3), array_fill(0, 6, 3), [18, 18, 18], 'R24', 'VAK', true],
            'D17' => [$full, $full, $full, [24, 24, 24], 'R24', 'VAK', true],
        ];
    }

    /**
     * @param  array<int, int>  $visual
     * @param  array<int, int>  $auditory
     * @param  array<int, int>  $kinesthetic
     * @param  array<int, int>  $scores
     */
    #[DataProvider('decisionFixtures')]
    public function test_decision_fixture_matches_the_srs(array $visual, array $auditory, array $kinesthetic, array $scores, string $rule, string $highlighted, bool $isUniform): void
    {
        $byCode = [];
        foreach (['V' => $visual, 'A' => $auditory, 'K' => $kinesthetic] as $modality => $values) {
            foreach ($values as $index => $value) {
                $byCode[$modality.($index + 1)] = $value;
            }
        }
        $responses = array_map(fn (array $item): array => ['item_id' => $item['item_key'], 'value' => $byCode[$item['code']]], self::instrument());

        $result = $this->score($responses);

        $this->assertSame($scores, array_values($result->scores));
        $this->assertSame($rule, $result->terminalRule->value);
        $this->assertSame($highlighted, $result->highlighted);
        $this->assertSame($isUniform, $result->isUniform);
        $this->assertCount(18, array_unique(array_column($result->trace, 'item_id')));
        $this->assertEquals($result, $this->score(array_reverse($responses)), 'Urutan jawaban tidak boleh mengubah hasil.');
    }

    /**
     * @return array<string, array{int}>
     */
    public static function itemIndexes(): array
    {
        $cases = [];
        foreach (range(0, 17) as $index) {
            $cases[sprintf('A%02d', $index + 1)] = [$index];
        }

        return $cases;
    }

    #[DataProvider('itemIndexes')]
    public function test_each_item_adds_only_to_its_own_modality(int $index): void
    {
        $responses = self::uniformResponses(2);
        $responses[$index]['value'] = 3;
        $expected = ['V' => 12, 'A' => 12, 'K' => 12];
        $expected[self::instrument()[$index]['code'][0]] = 13;

        $result = $this->score($responses);

        $this->assertSame($expected, $result->scores);
        $this->assertSame('R21', $result->terminalRule->value);
        $this->assertFalse($result->isUniform);
        $this->assertSame(
            ['rule_id' => sprintf('R%02d', $index + 1), 'item_id' => $responses[$index]['item_id'], 'value' => 3, 'modality' => self::instrument()[$index]['code'][0]],
            $result->trace[$index],
        );
    }

    /**
     * @return array<string, array{mixed}>
     */
    public static function invalidValues(): array
    {
        return ['null' => [null], 'zero' => [0], 'five' => [5], 'decimal' => [2.5], 'text' => ['dua'], 'numeric text' => ['2'], 'boolean' => [true]];
    }

    #[DataProvider('invalidValues')]
    public function test_rejects_an_invalid_value_and_names_the_item(mixed $value): void
    {
        $responses = self::uniformResponses(2);
        $responses[4]['value'] = $value;

        $this->assertSame(['I05'], $this->rejectedItems($responses));
    }

    public function test_rejects_missing_duplicate_and_unknown_items(): void
    {
        $missing = self::uniformResponses(2);
        unset($missing[9]);

        $this->assertSame(['I10'], $this->rejectedItems($missing));
        $this->assertSame(['I03'], $this->rejectedItems([...self::uniformResponses(2), ['item_id' => 'I03', 'value' => 2]]));
        $this->assertSame(['I19'], $this->rejectedItems([...self::uniformResponses(2), ['item_id' => 'I19', 'value' => 2]]));
        $this->assertSame(['responses'], $this->rejectedItems([...self::uniformResponses(2), 'rusak']));
    }

    /**
     * @param  array<int, mixed>  $responses
     * @return array<int, string>
     */
    private function rejectedItems(array $responses): array
    {
        try {
            $this->score($responses);
        } catch (InvalidResponsesException $exception) {
            return array_keys($exception->errors);
        }

        $this->fail('Jawaban yang tidak sah diterima.');
    }

    /**
     * @param  array<int, mixed>  $responses
     */
    private function score(array $responses): ScoringResult
    {
        $items = array_map(fn (array $item, int $index): array => [
            'item_id' => $item['item_key'],
            'modality' => $item['code'][0],
            'rule_id' => sprintf('R%02d', $index + 1),
        ], self::instrument(), array_keys(self::instrument()));

        return (new PreferenceScorer)->score($items, $responses, 15, 3);
    }

    /**
     * @return array<int, array{item_id: string, value: int}>
     */
    private static function uniformResponses(int $value): array
    {
        return array_map(fn (array $item): array => ['item_id' => $item['item_key'], 'value' => $value], self::instrument());
    }

    /**
     * @return array<int, array{item_key: string, code: string, text: string}>
     */
    private static function instrument(): array
    {
        return require __DIR__.'/../../../../database/data/instrument-2.0-rc1.php';
    }
}
