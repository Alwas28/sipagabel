<?php

namespace App\Enums;

enum TerminalRule: string
{
    case NoStrongPreference = 'R21';
    case SinglePreference = 'R22';
    case MixedPreference = 'R23';
    case EvenPreference = 'R24';

    public function label(): string
    {
        return match ($this) {
            self::NoStrongPreference => 'Belum tampak preferensi kuat',
            self::SinglePreference => 'Preferensi utama',
            self::MixedPreference => 'Preferensi campuran',
            self::EvenPreference => 'Relatif merata',
        };
    }
}
