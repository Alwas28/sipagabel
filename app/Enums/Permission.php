<?php

namespace App\Enums;

/**
 * Permissions an admin can grant to a role. Managing users and roles is deliberately
 * absent: whoever holds it could promote their own account to admin.
 */
enum Permission: string
{
    case ManageQuestionnaires = 'manage-questionnaires';
    case ViewRespondents = 'view-respondents';
    case ManageInstitutions = 'manage-institutions';
    case ExportData = 'export-data';
    case ViewAllData = 'view-all-data';
    case ViewArchive = 'view-archive';
    case ManageInstruments = 'manage-instruments';
    case ViewActivityLog = 'view-activity-log';

    public function label(): string
    {
        return match ($this) {
            self::ManageQuestionnaires => 'Kuesioner',
            self::ViewRespondents => 'Responden',
            self::ManageInstitutions => 'Sekolah/Kampus',
            self::ExportData => 'Ekspor Data',
            self::ViewAllData => 'Lihat data semua kuesioner',
            self::ViewArchive => 'Arsip 1.0',
            self::ManageInstruments => 'Instrumen',
            self::ViewActivityLog => 'Log Aktivitas',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::ManageQuestionnaires => 'Membuat dan mengelola kuesioner miliknya sendiri',
            self::ViewRespondents => 'Melihat responden dan identitas dari kuesionernya sendiri',
            self::ManageInstitutions => 'Menambah sekolah atau kampus',
            self::ExportData => 'Mengekspor data tanpa identitas dari kuesionernya sendiri',
            self::ViewAllData => 'Memperluas Responden dan Ekspor ke kuesioner orang lain, tanpa identitas',
            self::ViewArchive => 'Melihat data lama, termasuk data pribadi responden',
            self::ManageInstruments => 'Mengelola versi pernyataan dan parameter T/D',
            self::ViewActivityLog => 'Melihat catatan tindakan penting semua pengguna',
        };
    }
}
