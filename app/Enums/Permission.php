<?php

namespace App\Enums;

/**
 * Permissions an admin can grant to the researcher role. Admins always have all of them.
 */
enum Permission: string
{
    case ManageQuestionnaires = 'manage-questionnaires';
    case ViewRespondents = 'view-respondents';
    case ManageInstitutions = 'manage-institutions';
    case ExportData = 'export-data';

    public function label(): string
    {
        return match ($this) {
            self::ManageQuestionnaires => 'Kuesioner',
            self::ViewRespondents => 'Responden',
            self::ManageInstitutions => 'Sekolah/Kampus',
            self::ExportData => 'Ekspor Data',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::ManageQuestionnaires => 'Membuat dan mengelola kuesioner miliknya sendiri',
            self::ViewRespondents => 'Melihat responden dan identitas dari kuesionernya sendiri',
            self::ManageInstitutions => 'Menambah sekolah atau kampus',
            self::ExportData => 'Mengekspor data tanpa identitas dari kuesionernya sendiri',
        };
    }
}
