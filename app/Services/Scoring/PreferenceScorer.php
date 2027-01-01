<?php

namespace App\Services\Scoring;

use App\Enums\TerminalRule;

/**
 * Implements rules R01-R24 of SRS 2.0-RC1, section 5. Has no framework or database dependency.
 */
class PreferenceScorer
{
    private const MIN_VALUE = 1;

    private const MAX_VALUE = 4;

    /**
     * @param  array<int, array{item_id: string, modality: string, rule_id: string}>  $items
     * @param  array<int, mixed>  $responses  Each entry is expected to be {item_id, value}.
     *
     * @throws InvalidResponsesException
     */
    public function score(array $items, array $responses, int $threshold, int $tolerance): ScoringResult
    {
        $values = $this->validate($items, $responses);

        $scores = ['V' => 0, 'A' => 0, 'K' => 0];
        $trace = [];

        foreach ($items as $item) {
            $value = $values[$item['item_id']];
            $scores[$item['modality']] += $value;
            $trace[] = [
                'rule_id' => $item['rule_id'],
                'item_id' => $item['item_id'],
                'value' => $value,
                'modality' => $item['modality'],
            ];
        }

        $highest = max($scores);
        $highlighted = array_keys(array_filter(
            $scores,
            fn (int $score): bool => $score >= $threshold && $highest - $score <= $tolerance,
        ));

        return new ScoringResult(
            scores: $scores,
            highlighted: implode('', $highlighted),
            terminalRule: match (count($highlighted)) {
                0 => TerminalRule::NoStrongPreference,
                1 => TerminalRule::SinglePreference,
                2 => TerminalRule::MixedPreference,
                3 => TerminalRule::EvenPreference,
            },
            isUniform: count(array_unique($values)) === 1,
            trace: $trace,
        );
    }

    /**
     * Rule R19. Duplicates are detected before the answers are keyed by item id.
     *
     * @param  array<int, array{item_id: string, modality: string, rule_id: string}>  $items
     * @param  array<int, mixed>  $responses
     * @return array<string, int>
     *
     * @throws InvalidResponsesException
     */
    private function validate(array $items, array $responses): array
    {
        $knownIds = array_column($items, 'item_id');
        $values = [];
        $errors = [];

        foreach ($responses as $response) {
            $itemId = is_array($response) ? ($response['item_id'] ?? null) : null;

            if (! is_string($itemId) || ! in_array($itemId, $knownIds, true)) {
                $errors[is_string($itemId) ? $itemId : 'responses'] = 'Pernyataan tidak dikenal.';

                continue;
            }

            if (array_key_exists($itemId, $values)) {
                $errors[$itemId] = 'Pernyataan dijawab lebih dari sekali.';

                continue;
            }

            $values[$itemId] = $response['value'] ?? null;
        }

        foreach ($knownIds as $itemId) {
            if (! isset($values[$itemId])) {
                $errors[$itemId] ??= 'Pernyataan belum dijawab.';
            } elseif (! is_int($values[$itemId]) || $values[$itemId] < self::MIN_VALUE || $values[$itemId] > self::MAX_VALUE) {
                $errors[$itemId] ??= 'Jawaban harus bernilai 1 sampai 4.';
            }
        }

        if ($errors !== []) {
            throw new InvalidResponsesException($errors);
        }

        return $values;
    }
}
