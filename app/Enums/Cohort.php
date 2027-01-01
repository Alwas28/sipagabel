<?php

namespace App\Enums;

enum Cohort: string
{
    case Test = 'test';
    case Pilot = 'pilot';
    case Main = 'main';

    public function label(): string
    {
        return match ($this) {
            self::Test => 'Uji',
            self::Pilot => 'Pilot',
            self::Main => 'Utama',
        };
    }

    /**
     * Label that also says what the data is for. Used in forms, where there is room for it.
     */
    public function descriptiveLabel(): string
    {
        return match ($this) {
            self::Test => 'Uji (cek tautan)',
            self::Pilot => 'Pilot (uji instrumen)',
            self::Main => 'Utama (data penelitian)',
        };
    }

    /**
     * Choices for real data. Trial answers are never chosen by hand.
     *
     * @return array<string, string>
     */
    public static function options(bool $withMain = true): array
    {
        $cohorts = $withMain ? [self::Pilot, self::Main] : [self::Pilot];

        return array_combine(
            array_column($cohorts, 'value'),
            array_map(fn (self $cohort): string => $cohort->descriptiveLabel(), $cohorts),
        );
    }
}
