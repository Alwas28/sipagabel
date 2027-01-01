<?php

namespace App\Enums;

enum ExportFormat: string
{
    case Excel = 'xlsx';
    case CsvSemicolon = 'csv-titik-koma';
    case CsvComma = 'csv-koma';

    public function label(): string
    {
        return match ($this) {
            self::Excel => 'Excel (.xlsx)',
            self::CsvSemicolon => 'CSV, pemisah titik koma (;)',
            self::CsvComma => 'CSV, pemisah koma (,)',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return array_column(array_map(fn (self $format): array => [$format->value, $format->label()], self::cases()), 1, 0);
    }
}
