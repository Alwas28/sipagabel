<?php

namespace App\Models;

use App\Enums\Modality;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

#[Fillable(['item_key', 'code', 'modality', 'rule_key', 'text', 'sort_order'])]
class Item extends Model
{
    protected static function booted(): void
    {
        $guard = function (Item $item): void {
            if (! $item->instrumentVersion->isDraft()) {
                throw new LogicException('Items of a released version cannot be changed.');
            }
        };

        static::updating($guard);
        static::deleting($guard);
    }

    /**
     * @return BelongsTo<InstrumentVersion, $this>
     */
    public function instrumentVersion(): BelongsTo
    {
        return $this->belongsTo(InstrumentVersion::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'modality' => Modality::class,
        ];
    }
}
