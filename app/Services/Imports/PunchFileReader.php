<?php

namespace App\Services\Imports;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use SimpleXMLElement;
use ZipArchive;

/**
 * Reads the rows of a file from a fingerprint device: its own text log (.dat, .txt), CSV or Excel (.xlsx).
 * An .xlsx file is a zip of XML files, and we only need the cells of the first sheet, so there is no spreadsheet library.
 */
class PunchFileReader
{
    private const MAX_UNPACKED = 60 * 1024 * 1024; // a small zip can unpack to gigabytes

    /** @return array<int, list<string>> line number → cells */
    public function rows(UploadedFile $file): array
    {
        $rows = strtolower($file->getClientOriginalExtension()) === 'xlsx' ? $this->excel($file->getRealPath()) : $this->text($file->get());
        $rows = array_filter($rows, fn (array $cells) => implode('', $cells) !== '');

        return $rows ?: throw self::unreadable('empty');
    }

    /** @return array<int, list<string>> */
    private function text(string $content): array
    {
        $content = match (true) {
            str_starts_with($content, "\xFF\xFE") => mb_convert_encoding(substr($content, 2), 'UTF-8', 'UTF-16LE'), // "Unicode text" from Excel
            str_starts_with($content, "\xEF\xBB\xBF") => substr($content, 3),
            ! mb_check_encoding($content, 'UTF-8') => iconv('Windows-1256', 'UTF-8//IGNORE', $content), // older Arabic Windows
            default => $content,
        };
        if (str_contains($content, "\0")) {
            throw self::unreadable('format'); // an old .xls or another binary file with a changed name
        }

        $lines = preg_split('/\R/u', $content);
        $sample = implode("\n", array_slice($lines, 0, 20));
        $separator = collect(["\t", ';', ','])->sortByDesc(fn (string $s) => substr_count($sample, $s))->first();

        $rows = [];
        foreach ($lines as $i => $line) {
            $rows[$i + 1] = array_map(fn (?string $cell) => trim((string) $cell), str_getcsv($line, $separator, '"', ''));
        }

        return $rows;
    }

    /** @return array<int, list<string>> */
    private function excel(string $path): array
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw self::unreadable('format');
        }

        try {
            $sheet = $this->xml($zip, 'xl/worksheets/sheet1.xml') ?? throw self::unreadable('format');
            $shared = [];
            foreach ($this->xml($zip, 'xl/sharedStrings.xml')?->si ?? [] as $item) {
                $shared[] = $this->string($item);
            }

            $rows = [];
            foreach ($sheet->sheetData->row as $row) {
                $cells = [];
                foreach ($row->c as $cell) {
                    $cells[$this->column((string) $cell['r'], count($cells))] = trim(match ((string) $cell['t']) {
                        's' => $shared[(int) $cell->v] ?? '',
                        'inlineStr' => $this->string($cell->is),
                        default => (string) $cell->v,
                    });
                }
                if ($cells) {
                    // Empty cells are left out of the file; put them back so the columns stay in line.
                    $rows[(int) $row['r'] ?: count($rows) + 1] = array_replace(array_fill(0, max(array_keys($cells)) + 1, ''), $cells);
                }
            }

            return $rows;
        } finally {
            $zip->close();
        }
    }

    private function xml(ZipArchive $zip, string $name): ?SimpleXMLElement
    {
        $stat = $zip->statName($name);
        if ($stat === false) {
            return null;
        }
        if ($stat['size'] > self::MAX_UNPACKED) {
            throw self::unreadable('size');
        }

        return simplexml_load_string($zip->getFromName($name), options: LIBXML_NONET) ?: throw self::unreadable('format');
    }

    /** Plain text, or the pieces of a text with several formats. */
    private function string(SimpleXMLElement $item): string
    {
        $text = (string) $item->t;
        foreach ($item->r as $run) {
            $text .= $run->t;
        }

        return $text;
    }

    /** "C7" → 2 */
    private function column(string $reference, int $next): int
    {
        if (! preg_match('/^([A-Z]{1,3})\d+$/', $reference, $m)) {
            return $next;
        }

        return array_reduce(str_split($m[1]), fn (int $n, string $letter) => $n * 26 + ord($letter) - 64, 0) - 1;
    }

    private static function unreadable(string $why): ValidationException
    {
        return ValidationException::withMessages(['file' => [__("messages.imports.{$why}")]]);
    }
}
