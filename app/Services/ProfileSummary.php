<?php

namespace App\Services;

use App\Enums\Modality;
use App\Enums\TerminalRule;
use App\Models\Profile;
use App\Models\ResponseSession;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Aggregated results of a set of submissions, without any respondent data.
 */
final readonly class ProfileSummary
{
    /**
     * @param  array<int, array{label: string, count: int, percentage: float}>  $rules
     * @param  array<int, array{label: string, average: float}>  $averages
     * @param  array<int, array{rule: TerminalRule, count: int, percentage: float}>  $outcomes
     * @param  array<int, array{label: string, count: int, percentage: float}>  $prominent
     */
    private function __construct(
        public int $total,
        public array $rules,
        public array $averages,
        public array $outcomes,
        public array $prominent,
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
            outcomes: $total === 0 ? [] : self::outcomes($counts, $total),
            prominent: $total === 0 ? [] : self::prominent($counts, $total),
        );
    }

    /**
     * The most frequent kinds of result. More than one when they are tied.
     *
     * @return array<int, array{rule: TerminalRule, count: int, percentage: float}>
     */
    public function mostFrequent(): array
    {
        $highest = max([0, ...array_column($this->outcomes, 'count')]);

        return array_values(array_filter($this->outcomes, fn (array $outcome): bool => $outcome['count'] === $highest));
    }

    /**
     * Respondents per kind of result, whichever modality it concerns.
     *
     * @param  Collection<int, object>  $counts
     * @return array<int, array{rule: TerminalRule, count: int, percentage: float}>
     */
    private static function outcomes(Collection $counts, int $total): array
    {
        $rules = [TerminalRule::SinglePreference, TerminalRule::MixedPreference, TerminalRule::EvenPreference, TerminalRule::NoStrongPreference];

        return array_map(function (TerminalRule $rule) use ($counts, $total): array {
            $count = (int) $counts->where('terminal_rule', $rule->value)->sum('total');

            return ['rule' => $rule, 'count' => $count, 'percentage' => round($count / $total * 100, 1)];
        }, $rules);
    }

    /**
     * Respondents for whom a modality stands out. A mixed preference counts for both of its modalities.
     *
     * @param  Collection<int, object>  $counts
     * @return array<int, array{label: string, count: int, percentage: float}>
     */
    private static function prominent(Collection $counts, int $total): array
    {
        $standingOut = $counts->whereIn('terminal_rule', [TerminalRule::SinglePreference->value, TerminalRule::MixedPreference->value]);

        return array_map(function (Modality $modality) use ($standingOut, $total): array {
            $count = (int) $standingOut->filter(fn (object $row): bool => str_contains($row->highlighted, $modality->value))->sum('total');

            return ['label' => $modality->label(), 'count' => $count, 'percentage' => round($count / $total * 100, 1)];
        }, Modality::cases());
    }
}
