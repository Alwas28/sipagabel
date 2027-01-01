<?php

namespace App\Models;

use App\Enums\Modality;
use App\Enums\TerminalRule;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

#[Fillable(['score_v', 'score_a', 'score_k', 'terminal_rule', 'highlighted', 'uniform_flag', 'trace', 'computed_at'])]
class Profile extends Model
{
    /**
     * @return BelongsTo<ResponseSession, $this>
     */
    public function responseSession(): BelongsTo
    {
        return $this->belongsTo(ResponseSession::class);
    }

    /**
     * @return array<int, Modality>
     */
    public function highlightedModalities(): array
    {
        return $this->highlighted === '' ? [] : array_map(Modality::from(...), str_split($this->highlighted));
    }

    /**
     * Result text shown to respondents, worded exactly as in SRS section 7.
     */
    public function respondentText(): string
    {
        $names = array_map(fn (Modality $modality): string => $modality->label(), $this->highlightedModalities());

        return match ($this->terminal_rule) {
            TerminalRule::NoStrongPreference => 'Jawaban Anda saat ini belum menunjukkan preferensi kuat pada salah satu modalitas menurut kriteria sistem.',
            TerminalRule::SinglePreference => "Saat ini skor preferensi {$names[0]} paling menonjol menurut kriteria sistem.",
            TerminalRule::MixedPreference => "Saat ini profil preferensi Anda mencakup {$names[0]} dan {$names[1]} dengan skor yang berdekatan.",
            TerminalRule::EvenPreference => 'Saat ini skor preferensi Visual, Auditori, dan Kinestetik relatif merata menurut kriteria sistem.',
        };
    }

    /**
     * The trace grouped by modality, with the statement text of each item.
     *
     * @return array<string, Collection<int, array{item_id: string, rule_id: string, value: int, text: string}>>
     */
    public function evidence(): array
    {
        $texts = $this->responseSession->instrumentVersion->items->pluck('text', 'item_key');
        $trace = collect($this->trace)->map(fn (array $entry): array => [...$entry, 'text' => $texts[$entry['item_id']]]);

        return collect(Modality::cases())
            ->mapWithKeys(fn (Modality $modality): array => [
                $modality->value => $trace->where('modality', $modality->value)->sortBy('item_id')->values(),
            ])->all();
    }

    /**
     * Short text for lists, for example "Preferensi campuran: Visual, Auditori".
     */
    public function summary(): string
    {
        $names = array_map(fn (Modality $modality): string => $modality->label(), $this->highlightedModalities());

        return in_array($this->terminal_rule, [TerminalRule::SinglePreference, TerminalRule::MixedPreference], true)
            ? $this->terminal_rule->label().': '.implode(', ', $names)
            : $this->terminal_rule->label();
    }

    public function score(Modality $modality): int
    {
        return match ($modality) {
            Modality::Visual => $this->score_v,
            Modality::Auditory => $this->score_a,
            Modality::Kinesthetic => $this->score_k,
        };
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'terminal_rule' => TerminalRule::class,
            'uniform_flag' => 'boolean',
            'trace' => 'array',
            'score_v' => 'integer',
            'score_a' => 'integer',
            'score_k' => 'integer',
            'computed_at' => 'datetime',
        ];
    }
}
