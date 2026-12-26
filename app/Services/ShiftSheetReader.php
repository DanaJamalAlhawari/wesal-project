<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use ZipArchive;

class ShiftSheetReader
{
    // A small, fixed template: nurse_email, department_id, starts_at, ends_at.
    public static function read(UploadedFile $file): array
    {
        $rows = [];
        if (strtolower($file->getClientOriginalExtension()) === 'csv') {
            $stream = fopen($file->getRealPath(), 'r');
            try { while (($row = fgetcsv($stream, 0, ',', '"', '')) !== false) { $rows[] = $row; if (count($rows) > 1001) self::fail('Maximum 1000 shifts per file.'); } }
            finally { fclose($stream); }
        } else {
            $zip = new ZipArchive();
            if ($zip->open($file->getRealPath()) !== true) self::fail('Invalid XLSX file.');
            try {
                if ($zip->locateName('xl/workbook.xml') !== false) {
                    $workbook = self::xml($zip, 'xl/workbook.xml');
                    if (in_array((string) $workbook->workbookPr['date1904'], ['1', 'true'], true)) self::fail('Use the standard Excel 1900 date system or export ISO dates as CSV.');
                }
                $shared = [];
                if ($zip->locateName('xl/sharedStrings.xml') !== false) {
                    foreach (self::xml($zip, 'xl/sharedStrings.xml')->si as $item) {
                        $text = ''; foreach ($item->xpath('.//*[local-name()="t"]') ?: [] as $part) $text .= (string) $part;
                        $shared[] = $text;
                    }
                }
                $sheet = self::xml($zip, 'xl/worksheets/sheet1.xml');
                foreach ($sheet->sheetData->row as $sheetRow) {
                    $row = [];
                    foreach ($sheetRow->c as $cell) {
                        if (isset($cell->f)) self::fail('Use values, not formulas, in the shift template.');
                        preg_match('/^[A-Z]+/', (string) $cell['r'], $letters);
                        $column = 0; foreach (str_split($letters[0] ?? '') as $letter) $column = $column * 26 + ord($letter) - 64;
                        if ($column < 1 || $column > 4) self::fail('The template must have exactly four columns.');
                        $value = (string) $cell->v;
                        if ((string) $cell['t'] === 's') $value = $shared[(int) $value] ?? '';
                        if ((string) $cell['t'] === 'inlineStr') { $value = ''; foreach ($cell->xpath('.//*[local-name()="t"]') ?: [] as $part) $value .= (string) $part; }
                        $row[$column - 1] = $value;
                    }
                    $rows[] = array_replace(['', '', '', ''], $row);
                    if (count($rows) > 1001) self::fail('Maximum 1000 shifts per file.');
                }
            } finally { $zip->close(); }
        }
        $header = array_map(fn ($v) => strtolower(trim((string) $v, "\xEF\xBB\xBF \t\r\n")), array_shift($rows) ?? []);
        if ($header !== ['nurse_email', 'department_id', 'starts_at', 'ends_at']) self::fail('Expected headers: nurse_email,department_id,starts_at,ends_at');
        $result = [];
        foreach ($rows as $index => $row) {
            if (!array_filter($row, fn ($v) => trim((string) $v) !== '')) continue;
            if (count($row) !== 4) self::fail('Row '.($index + 2).' must contain four cells.');
            $data = array_combine($header, array_map(fn ($v) => trim((string) $v), $row));
            foreach (['starts_at', 'ends_at'] as $key) {
                // Excel's standard 1900 date system; text ISO dates work too.
                if (is_numeric($data[$key])) {
                    if ((float) $data[$key] < 1 || (float) $data[$key] > 2958465) self::fail('Excel date is out of range.');
                    $data[$key] = \Carbon\Carbon::parse('1899-12-30')->addSeconds((int) round((float) $data[$key] * 86400))->format('Y-m-d H:i:s');
                }
            }
            $result[] = $data;
        }
        if (!$result) self::fail('The sheet contains no shifts.');
        return $result;
    }

    private static function xml(ZipArchive $zip, string $path): \SimpleXMLElement
    {
        $stat = $zip->statName($path);
        if (!$stat || $stat['size'] > 2000000) self::fail('Missing or oversized XLSX worksheet.');
        $content = $zip->getFromName($path);
        if (preg_match('/<!DOCTYPE|<!ENTITY/i', $content)) self::fail('Unsupported XLSX XML content.');
        $old = libxml_use_internal_errors(true);
        try { $xml = simplexml_load_string($content, \SimpleXMLElement::class, LIBXML_NONET); }
        finally { libxml_clear_errors(); libxml_use_internal_errors($old); }
        if ($xml === false) self::fail('Invalid XLSX XML.');
        return $xml;
    }

    private static function fail(string $message): never { throw ValidationException::withMessages(['file' => $message]); }
}
