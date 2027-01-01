<?php

namespace App\Enums;

enum VersionStatus: string
{
    case Draft = 'draft';
    case Active = 'active';
    case Retired = 'retired';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Active => 'Aktif',
            self::Retired => 'Tidak dipakai',
        };
    }
}
