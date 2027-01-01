<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LegacyResponse extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    /**
     * @return BelongsTo<LegacyQuestionnaire, $this>
     */
    public function questionnaire(): BelongsTo
    {
        return $this->belongsTo(LegacyQuestionnaire::class, 'legacy_questionnaire_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_tie' => 'boolean',
            'submitted_at' => 'datetime',
        ];
    }
}
