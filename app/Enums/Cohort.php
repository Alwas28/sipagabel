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
}
