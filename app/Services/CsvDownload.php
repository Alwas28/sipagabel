<?php

namespace App\Services;

use Symfony\Component\HttpFoundation\StreamedResponse;

final class CsvDownload
{
    public const SEPARATORS = [',' => 'Koma (,)', ';' => 'Titik koma (;), untuk Excel berbahasa Indonesia'];

    /**
     * Stream rows as a UTF-8 file that spreadsheets open with the right characters.
     *
     * @param  array<int, string>  $header
     * @param  iterable<array<int, scalar|null>>  $rows
     */
    public static function create(string $filename, array $header, iterable $rows, string $separator): StreamedResponse
    {
        return response()->streamDownload(function () use ($header, $rows, $separator): void {
            $output = fopen('php://output', 'w');
            fwrite($output, "\u{FEFF}");
            fputcsv($output, $header, $separator, escape: '');

            foreach ($rows as $row) {
                fputcsv($output, array_map(self::neutralize(...), $row), $separator, escape: '');
            }

            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    /**
     * Text that a spreadsheet would run as a formula gets a leading apostrophe.
     */
    private static function neutralize(string|int|float|bool|null $value): string|int|float|null
    {
        if (is_bool($value)) {
            return (int) $value;
        }

        return is_string($value) && preg_match('/^[=+\-@\t\r]/', $value) ? "'{$value}" : $value;
    }
}
