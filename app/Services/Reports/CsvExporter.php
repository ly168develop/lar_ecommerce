<?php

declare(strict_types=1);

namespace App\Services\Reports;

use Symfony\Component\HttpFoundation\StreamedResponse;

/** Streams a CSV that opens correctly in Excel and cannot smuggle spreadsheet formulas. */
class CsvExporter
{
    /**
     * @param  list<string>  $headers
     * @param  iterable<int, list<scalar|null>>  $rows
     */
    public function download(string $filename, array $headers, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel reads Vietnamese correctly
            fputcsv($out, array_map($this->cell(...), $headers), ',', '"', '');
            foreach ($rows as $row) {
                fputcsv($out, array_map($this->cell(...), $row), ',', '"', '');
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Neutralise CSV/formula injection: a cell starting with = + - @ (or tab/CR) is prefixed with a quote. */
    public function cell(mixed $value): string
    {
        $text = (string) $value;

        return $text !== '' && str_contains("=+-@\t\r", $text[0]) && ! is_numeric($text) ? "'".$text : $text;
    }
}
