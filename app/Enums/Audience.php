<?php

namespace App\Enums;

enum Audience: string
{
    case Student = 'siswa';
    case UniversityStudent = 'mahasiswa';

    public function label(): string
    {
        return match ($this) {
            self::Student => 'Siswa',
            self::UniversityStudent => 'Mahasiswa',
        };
    }
}
