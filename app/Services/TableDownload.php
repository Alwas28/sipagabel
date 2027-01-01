<?php

namespace App\Services;

use App\Enums\ExportFormat;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Entity\SheetView;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Streams a table as an Excel or CSV file without loading every row into memory.
 */
final class TableDownload
{
    /**
     * @param  string  $name  File name without its extension.
     * @param  array<int, string>  $header
     * @param  iterable<array<int, scalar|null>>  $rows
     */
    public static function create(string $name, array $header, iterable $rows, ExportFormat $format): StreamedResponse
    {
        [$write, $extension, $type] = match ($format) {
            ExportFormat::Excel => [fn () => self::writeExcel($header, $rows), 'xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
            ExportFormat::CsvSemicolon => [fn () => self::writeCsv($header, $rows, ';'), 'csv', 'text/csv; charset=UTF-8'],
            ExportFormat::CsvComma => [fn () => self::writeCsv($header, $rows, ','), 'csv', 'text/csv; charset=UTF-8'],
        };

        return response()->streamDownload($write, "{$name}.{$extension}", ['Content-Type' => $type, 'Cache-Control' => 'private, no-store']);
    }

    /**
     * @param  array<int, string>  $header
     * @param  iterable<array<int, scalar|null>>  $rows
     */
    private static function writeExcel(array $header, iterable $rows): void
    {
        $writer = new Writer;
        $writer->openToFile('php://output');
        $writer->getCurrentSheet()->setName('Data')->setSheetView((new SheetView)->setFreezeRow(2));
        $writer->addRow(Row::fromValues($header, (new Style)->setFontBold()));

        foreach ($rows as $row) {
            $writer->addRow(new Row(array_map(self::cell(...), $row)));
        }

        $writer->close();
    }

    /**
     * Text is always stored as text, so a value that starts with "=" never becomes a formula.
     */
    private static function cell(string|int|float|bool|null $value): Cell
    {
        return match (true) {
            is_bool($value) => new Cell\NumericCell((int) $value, null),
            is_string($value) && $value !== '' => new Cell\StringCell($value, null),
            default => Cell::fromValue($value),
        };
    }

    /**
     * The byte order mark makes spreadsheets read the file as UTF-8.
     *
     * @param  array<int, string>  $header
     * @param  iterable<array<int, scalar|null>>  $rows
     */
    private static function writeCsv(array $header, iterable $rows, string $separator): void
    {
        $output = fopen('php://output', 'w');
        fwrite($output, "\u{FEFF}");
        fputcsv($output, $header, $separator, escape: '');

        foreach ($rows as $row) {
            fputcsv($output, array_map(self::neutralize(...), $row), $separator, escape: '');
        }

        fclose($output);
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
