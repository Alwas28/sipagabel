<?php

namespace App\Models;

use App\Enums\VersionStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use LogicException;

#[Fillable(['config_key', 'rules_version', 'threshold', 'tolerance', 'status', 'note'])]
class DecisionConfig extends Model
{
    protected static function booted(): void
    {
        static::updating(function (DecisionConfig $config): void {
            if ($config->isDirty(['config_key', 'rules_version', 'threshold', 'tolerance'])) {
                throw new LogicException('Decision parameters cannot be changed; create a new configuration.');
            }
        });
    }

    public static function active(): self
    {
        return self::query()->where('status', VersionStatus::Active)->latest('id')->firstOrFail();
    }

    public function activate(User $approver): void
    {
        DB::transaction(function () use ($approver): void {
            self::query()->where('status', VersionStatus::Active)->whereKeyNot($this->id)->update(['status' => VersionStatus::Retired]);
            $this->status = VersionStatus::Active;
            $this->approved_by = $approver->id;
            $this->approved_at = now();
            $this->save();
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => VersionStatus::class,
            'threshold' => 'integer',
            'tolerance' => 'integer',
            'approved_at' => 'datetime',
        ];
    }
}
