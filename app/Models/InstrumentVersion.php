<?php

namespace App\Models;

use App\Enums\VersionStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use LogicException;

#[Fillable(['version', 'status', 'checksum', 'released_at', 'main_opened_at'])]
class InstrumentVersion extends Model
{
    /**
     * @return HasMany<Item, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(Item::class)->orderBy('sort_order');
    }

    public static function active(): self
    {
        return self::query()->where('status', VersionStatus::Active)->latest('released_at')->latest('id')->firstOrFail();
    }

    public function isDraft(): bool
    {
        return $this->status === VersionStatus::Draft;
    }

    public function acceptsMainData(): bool
    {
        return $this->main_opened_at !== null;
    }

    /**
     * @return array<int, array{item_id: string, modality: string, rule_id: string}>
     */
    public function scoringItems(): array
    {
        return $this->items->map(fn (Item $item): array => [
            'item_id' => $item->item_key,
            'modality' => $item->modality->value,
            'rule_id' => $item->rule_key,
        ])->all();
    }

    public function calculateChecksum(): string
    {
        return hash('sha256', json_encode(
            $this->items->map(fn (Item $item): array => [$item->item_key, $item->code, $item->text])->all(),
            JSON_UNESCAPED_UNICODE,
        ));
    }

    /**
     * Start a new draft whose items are copied from this version.
     */
    public function copyAs(string $version): self
    {
        return DB::transaction(function () use ($version): self {
            $copy = self::query()->create(['version' => $version, 'status' => VersionStatus::Draft]);

            foreach ($this->items as $item) {
                $copy->items()->create($item->only(['item_key', 'code', 'modality', 'rule_key', 'text', 'sort_order']));
            }

            return $copy;
        });
    }

    /**
     * Lock the items and make this the version used by newly activated questionnaires.
     */
    public function release(): void
    {
        if (! $this->isDraft()) {
            throw new LogicException('Only a draft version can be released.');
        }

        DB::transaction(function (): void {
            self::query()->where('status', VersionStatus::Active)->update(['status' => VersionStatus::Retired]);
            $this->update([
                'status' => VersionStatus::Active,
                'released_at' => now(),
                'checksum' => $this->calculateChecksum(),
            ]);
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => VersionStatus::class,
            'released_at' => 'datetime',
            'main_opened_at' => 'datetime',
        ];
    }
}
