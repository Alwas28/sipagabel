<?php

namespace App\Services\Scoring;

use App\Enums\TerminalRule;

final readonly class ScoringResult
{
    /**
     * @param  array{V: int, A: int, K: int}  $scores
     * @param  string  $highlighted  Modalities in H, always ordered V, A, K.
     * @param  array<int, array{rule_id: string, item_id: string, value: int, modality: string}>  $trace
     */
    public function __construct(
        public array $scores,
        public string $highlighted,
        public TerminalRule $terminalRule,
        public bool $isUniform,
        public array $trace,
    ) {}
}
