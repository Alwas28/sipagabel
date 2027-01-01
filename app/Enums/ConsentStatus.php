<?php

namespace App\Enums;

enum ConsentStatus: string
{
    case Agreed = 'agreed';
    case Declined = 'declined';

    public function label(): string
    {
        return match ($this) {
            self::Agreed => 'Setuju',
            self::Declined => 'Menolak riset',
        };
    }
}
