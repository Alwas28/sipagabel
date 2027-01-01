<?php

namespace App\Services;

use App\Enums\Modality;
use App\Enums\TerminalRule;
use App\Models\Profile;
use App\Models\ResponseSession;
use Illuminate\Database\Eloquent\Builder;

/**
 * Aggregated results of a set of submissions, without any respondent data.
 */
final readonly class ProfileSummary
{
    /**
     * @param  array<int, array{label: string, count: int, percentage: float}>  $rules
     * @param  array<int, array{label: string, average: float}>  $averages
     */
    private function __construct(
        public int $total,
        public array $rules,
        public array $averages,
    ) {}

    /**
     * @param  Builder<ResponseSession>  $sessions
     */
    public static function of(Builder $sessions): self
    {
        $profiles = Profile::query()->whereIn('response_session_id', $sessions->clone()->select('response_sessions.id'));
        $averages = $profiles->clone()->toBase()->selectRaw('count(*) as total, avg(score_v) as v, avg(score_a) as a, avg(score_k) as k')->first();
        $counts = $profiles->clone()->toBase()
            ->selectRaw('terminal_rule, highlighted, count(*) as total')
            ->groupBy('terminal_rule', 'highlighted')
            ->orderBy('terminal_rule')
            ->orderByDesc('highlighted')
            ->get();
        $total = (int) $averages->total;

        return new self(
            total: $total,
            rules: $counts->map(fn (object $row): array => [
                'label' => (new Profile)->forceFill(['terminal_rule' => TerminalRule::from($row->terminal_rule), 'highlighted' => $row->highlighted])->summary(),
                'count' => (int) $row->total,
                'percentage' => round($row->total / $total * 100, 1),
            ])->all(),
            averages: array_map(fn (Modality $modality): array => [
                'label' => $modality->label(),
                'average' => round((float) $averages->{strtolower($modality->value)}, 1),
            ], Modality::cases()),
        );
    }
}
