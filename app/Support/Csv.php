<?php

/*
 * Reports and exports (shared by all members).
 * Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
 * CSV downloads for staff. Every cell that a spreadsheet would read as a formula is defused,
 * so a name like =HYPERLINK(...) typed by a student cannot run in Excel (CSV injection).
 */

namespace App\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;

final class Csv
{
    public static function download(string $filename, array $header, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($header, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // byte-order mark: Excel then reads names in UTF-8
            fputcsv($out, $header);
            foreach ($rows as $row) {
                fputcsv($out, array_map([self::class, 'cell'], $row));
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Text starting with = + - @ tab or return gets a leading apostrophe; plain numbers stay numbers. */
    public static function cell(mixed $value): string
    {
        $value = (string) ($value ?? '');
        if ($value === '' || is_numeric($value)) {
            return $value;
        }

        return in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'".$value : $value;
    }
}
