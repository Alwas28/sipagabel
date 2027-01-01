<?php

namespace App\Models;

use App\Enums\Cohort;
use App\Enums\ConsentStatus;
use Database\Factories\ResponseSessionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

#[Fillable(['questionnaire_id', 'questionnaire_group_id', 'instrument_version_id', 'decision_config_id', 'cohort', 'is_test', 'consent_status', 'draft_answers'])]
class ResponseSession extends Model
{
    /** @use HasFactory<ResponseSessionFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::creating(function (ResponseSession $session): void {
            $session->code ??= 'S-'.Str::upper(Str::random(12));
            $session->submission_token ??= Str::random(40);
            $session->result_token ??= Str::random(40);
            $session->build_id ??= config('sipagabel.build_id');
        });
    }

    /**
     * @return BelongsTo<Questionnaire, $this>
     */
    public function questionnaire(): BelongsTo
    {
        return $this->belongsTo(Questionnaire::class);
    }

    /**
     * @return BelongsTo<QuestionnaireGroup, $this>
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(QuestionnaireGroup::class, 'questionnaire_group_id');
    }

    /**
     * @return BelongsTo<InstrumentVersion, $this>
     */
    public function instrumentVersion(): BelongsTo
    {
        return $this->belongsTo(InstrumentVersion::class);
    }

    /**
     * @return BelongsTo<DecisionConfig, $this>
     */
    public function decisionConfig(): BelongsTo
    {
        return $this->belongsTo(DecisionConfig::class);
    }

    /**
     * @return HasOne<Participant, $this>
     */
    public function participant(): HasOne
    {
        return $this->hasOne(Participant::class);
    }

    /**
     * @return HasMany<ItemResponse, $this>
     */
    public function responses(): HasMany
    {
        return $this->hasMany(ItemResponse::class);
    }

    /**
     * @return HasOne<Profile, $this>
     */
    public function profile(): HasOne
    {
        return $this->hasOne(Profile::class);
    }

    /**
     * @param  Builder<ResponseSession>  $query
     */
    public function scopeSubmitted(Builder $query): void
    {
        $query->whereNotNull('submitted_at');
    }

    /**
     * Real submissions that have not been replaced by a reopened one.
     *
     * @param  Builder<ResponseSession>  $query
     */
    public function scopeCounted(Builder $query): void
    {
        $query->submitted()->where('is_test', false)->whereNull('superseded_at');
    }

    /**
     * Counted submissions whose respondent agreed to take part in the research.
     *
     * @param  Builder<ResponseSession>  $query
     */
    public function scopeForResearch(Builder $query): void
    {
        $query->counted()->where('consent_status', ConsentStatus::Agreed);
    }

    public function isSubmitted(): bool
    {
        return $this->submitted_at !== null;
    }

    public function consentsToResearch(): bool
    {
        return $this->consent_status === ConsentStatus::Agreed;
    }

    /**
     * Whether the identity step is complete; people who declined only choose a group.
     */
    public function isIdentified(): bool
    {
        return $this->questionnaire_group_id !== null && (! $this->consentsToResearch() || $this->participant !== null);
    }

    /**
     * Identifies one person within a questionnaire, ignoring spacing and letter case.
     */
    public static function activeKeyFor(Questionnaire $questionnaire, string $studentNumber): string
    {
        return $questionnaire->id.':'.Str::upper(preg_replace('/\s+/', '', $studentNumber));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cohort' => Cohort::class,
            'consent_status' => ConsentStatus::class,
            'is_test' => 'boolean',
            'draft_answers' => 'array',
            'submitted_at' => 'datetime',
            'superseded_at' => 'datetime',
        ];
    }
}
