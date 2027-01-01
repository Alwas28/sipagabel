<?php

namespace App\Models;

use App\Enums\Audience;
use App\Enums\Cohort;
use App\Enums\Permission;
use App\Enums\QuestionnaireStatus;
use Database\Factories\QuestionnaireFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Date;

#[Fillable(['title', 'description', 'institution_id', 'audience', 'cohort', 'permission_note', 'starts_on', 'ends_on'])]
class Questionnaire extends Model
{
    /** @use HasFactory<QuestionnaireFactory> */
    use HasFactory;

    /** Characters that are easy to confuse when typed (0, O, 1, I, L) are left out. */
    private const CODE_CHARACTERS = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

    private const CODE_LENGTH = 8;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = ['status' => 'draft'];

    protected static function booted(): void
    {
        static::creating(function (Questionnaire $questionnaire): void {
            $questionnaire->code ??= self::generateCode();
        });
    }

    /**
     * @return BelongsTo<Institution, $this>
     */
    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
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
     * @return HasMany<QuestionnaireGroup, $this>
     */
    public function groups(): HasMany
    {
        return $this->hasMany(QuestionnaireGroup::class);
    }

    /**
     * @return HasMany<ResponseSession, $this>
     */
    public function responseSessions(): HasMany
    {
        return $this->hasMany(ResponseSession::class);
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }

    /**
     * @param  Builder<Questionnaire>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if (! $user->hasPermission(Permission::ViewAllData)) {
            $query->managedBy($user);
        }
    }

    /**
     * @param  Builder<Questionnaire>  $query
     */
    public function scopeManagedBy(Builder $query, User $user): void
    {
        if (! $user->isAdmin()) {
            $query->where(fn (Builder $query) => $query
                ->where('owner_id', $user->id)
                ->orWhereHas('members', fn (Builder $query) => $query->whereKey($user->id)));
        }
    }

    public function isManagedBy(User $user): bool
    {
        return $user->isAdmin()
            || $this->owner_id === $user->id
            || $this->members()->whereKey($user->id)->exists();
    }

    /**
     * Whether respondents can fill in this questionnaire today.
     */
    public function isOpen(): bool
    {
        $today = Date::now(config('sipagabel.timezone'))->toDateString();

        return $this->status === QuestionnaireStatus::Active
            && ($this->starts_on === null || $this->starts_on->toDateString() <= $today)
            && ($this->ends_on === null || $this->ends_on->toDateString() >= $today);
    }

    public function hasSubmissions(): bool
    {
        return $this->responseSessions()->submitted()->where('is_test', false)->exists();
    }

    public function publicUrl(): string
    {
        return route('fill.show', $this);
    }

    private static function generateCode(): string
    {
        do {
            $code = '';
            for ($i = 0; $i < self::CODE_LENGTH; $i++) {
                $code .= self::CODE_CHARACTERS[random_int(0, strlen(self::CODE_CHARACTERS) - 1)];
            }
        } while (self::query()->where('code', $code)->exists());

        return $code;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'audience' => Audience::class,
            'cohort' => Cohort::class,
            'status' => QuestionnaireStatus::class,
            'starts_on' => 'date',
            'ends_on' => 'date',
            'activated_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }
}
