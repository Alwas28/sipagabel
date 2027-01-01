<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LegacyQuestionnaire extends Model
{
    public const UPDATED_AT = null;

    public $incrementing = false;

    /**
     * @return HasMany<LegacyResponse, $this>
     */
    public function responses(): HasMany
    {
        return $this->hasMany(LegacyResponse::class);
    }
}
