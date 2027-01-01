<?php

namespace App\Enums;

enum Modality: string
{
    case Visual = 'V';
    case Auditory = 'A';
    case Kinesthetic = 'K';

    public function label(): string
    {
        return match ($this) {
            self::Visual => 'Visual',
            self::Auditory => 'Auditori',
            self::Kinesthetic => 'Kinestetik',
        };
    }
}
