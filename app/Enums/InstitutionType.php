<?php

namespace App\Enums;

enum InstitutionType: string
{
    case School = 'sekolah';
    case University = 'kampus';

    public function label(): string
    {
        return match ($this) {
            self::School => 'Sekolah',
            self::University => 'Kampus',
        };
    }
}
