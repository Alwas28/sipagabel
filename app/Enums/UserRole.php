<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Researcher = 'peneliti';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Researcher => 'Peneliti',
        };
    }
}
