<?php

namespace App\Services\Imports;

use Carbon\CarbonImmutable;

/**
 * Finds the person's number and the time in each row. Every device names and orders its columns differently, so:
 *  - with a header row, the columns are found by name (English or Arabic); there may be several time columns, e.g. in and out;
 *  - without one, the first cell is the number and the first date and time after it are the moment.
 *
 * 03/04/2026 can be April or March. If no date in the file settles it, day/month is assumed and the result says so.
 */
class PunchFileParser
{
    private const HEADERS = [
        'code' => '/^(no\.?|ac[- .]*no\.?|en ?no\.?|id|pin|code|(user|employee|emp|badge|staff|person)[ ._-]*(id|no\.?|number|code)?|رقم.*|الرقم.*|كود.*|الكود.*)$/iu',
        'moment' => '/^(date ?[\/&-]? ?time|date and time|timestamp|time ?stamp|check ?time|punch.*|التاريخ والوقت|وقت البصمة|البصمة)$/iu',
        'date' => '/^(date|day|التاريخ|تاريخ|اليوم)$/iu',
        'time' => '/^(time.*|(clock|check|sign)[ -]?(in|out)|in|out|entry|exit|الوقت|وقت.*|(ال)?دخول|(ال)?خروج|(ال)?حضور|(ال)?انصراف)$/iu',
    ];

    /**
     * @param  array<int, list<string>>  $rows
     * @return array{punches: list<array{line: int, code: string, at: string}>, unreadable: list<array{line: int, text: string}>, ambiguous: bool, month_first: bool}
     */
    public function parse(array $rows, ?bool $monthFirst = null): array
    {
        [$columns, $headerLine] = $this->header($rows);
        $rows = array_filter($rows, fn (int $line) => $line > $headerLine, ARRAY_FILTER_USE_KEY);

        [$detected, $ambiguous] = $this->dateOrder($rows);
        $monthFirst ??= $detected;

        $punches = $unreadable = [];
        foreach ($rows as $line => $cells) {
            $cells = array_map($this->plain(...), $cells);
            [$code, $moments] = $columns ? $this->byColumn($cells, $columns, $monthFirst) : $this->byOrder($cells, $monthFirst);

            if ($code === '' || $moments === []) {
                $unreadable[] = ['line' => $line, 'text' => mb_strimwidth(implode(' | ', $cells), 0, 80, '…')];
            }
            foreach ($code === '' ? [] : $moments as $moment) {
                $punches[] = ['line' => $line, 'code' => $code, 'at' => $moment];
            }
        }

        return ['punches' => $punches, 'unreadable' => $unreadable, 'ambiguous' => $ambiguous, 'month_first' => $monthFirst];
    }

    /** @return array{array<string, mixed>|null, int} The columns by name, and the line they were found on. */
    private function header(array $rows): array
    {
        foreach (array_slice($rows, 0, 10, true) as $line => $cells) {
            $found = [];
            foreach ($cells as $i => $cell) {
                foreach (self::HEADERS as $name => $pattern) {
                    if (preg_match($pattern, trim($cell))) {
                        $name === 'time' ? $found['time'][] = $i : $found[$name] ??= $i;

                        break;
                    }
                }
            }
            if (isset($found['code']) && (isset($found['moment']) || isset($found['time']))) {
                return [$found, $line];
            }
        }

        return [null, 0];
    }

    /** @return array{string, list<string>} */
    private function byColumn(array $cells, array $columns, bool $monthFirst): array
    {
        $code = $cells[$columns['code']] ?? '';

        if (isset($columns['moment'])) {
            $moment = $this->moment($cells[$columns['moment']] ?? '', $monthFirst);

            return [$code, $moment ? [$moment] : []];
        }

        $moments = [];
        foreach ($columns['time'] as $column) {
            // "Time" may hold the date as well; otherwise it belongs to the date column.
            $moments[] = $this->moment($cells[$column] ?? '', $monthFirst)
                ?? (isset($columns['date']) ? $this->moment(($cells[$columns['date']] ?? '').' '.($cells[$column] ?? ''), $monthFirst) : null);
        }

        return [$code, array_values(array_filter($moments))];
    }

    /** @return array{string, list<string>} */
    private function byOrder(array $cells, bool $monthFirst): array
    {
        $cells = array_values(array_filter($cells, fn (string $cell) => $cell !== ''));
        $code = array_shift($cells) ?? '';

        foreach ($cells as $i => $cell) {
            $moment = $this->moment($cell, $monthFirst) ?? $this->moment($cell.' '.($cells[$i + 1] ?? ''), $monthFirst);
            if ($moment) {
                return [$code, [$moment]];
            }
        }

        return [$code, []];
    }

    /** A date and a time in one text → "2026-12-22 08:59:00". Null when either is missing or impossible. */
    private function moment(string $text, bool $monthFirst): ?string
    {
        $text = trim($text);

        // Excel keeps dates as days since 1900, with the time as the fraction: 46378.375 is 09:00.
        if (preg_match('/^(\d{5})(\.\d+)?(?: (0?\.\d+))?$/', $text, $m) && $m[1] >= 36526 && $m[1] <= 73050) {
            $fraction = (float) ($m[3] ?? $m[2] ?? 0);

            return $fraction > 0
                ? CarbonImmutable::parse('1899-12-30')->addDays((int) $m[1])->addSeconds((int) round($fraction * 86400))->format('Y-m-d H:i:s')
                : null;
        }

        if (! preg_match('/^(.+?)[ T]+(\d{1,2}):(\d{2})(?::(\d{2}))?(?:\.\d+)?\s*(am|pm|ص|م)?$/iu', $text, $m)) {
            return null;
        }
        [, $date, $hour, $minute] = $m;
        [$hour, $second, $half] = [(int) $hour, (int) ($m[4] ?? 0), mb_strtolower($m[5] ?? '')];

        if ($half !== '') {
            if ($hour < 1 || $hour > 12) {
                return null;
            }
            $hour = $hour % 12 + (in_array($half, ['pm', 'م'], true) ? 12 : 0);
        }

        if (preg_match('#^(\d{4})[-/.](\d{1,2})[-/.](\d{1,2})(?:[ T]+0{1,2}:00(?::00)?)?$#', $date, $d)) {
            [$year, $month, $day] = [(int) $d[1], (int) $d[2], (int) $d[3]];
        } elseif (preg_match('#^(\d{1,2})[-/.](\d{1,2})[-/.](\d{4}|\d{2})(?:[ T]+0{1,2}:00(?::00)?)?$#', $date, $d)) {
            [$day, $month] = $monthFirst ? [(int) $d[2], (int) $d[1]] : [(int) $d[1], (int) $d[2]];
            $year = (int) $d[3] + ($d[3] < 100 ? 2000 : 0);
        } else {
            return null;
        }

        if (! checkdate($month, $day, $year) || $hour > 23 || $minute > 59 || $second > 59) {
            return null;
        }

        return sprintf('%04d-%02d-%02d %02d:%02d:%02d', $year, $month, $day, $hour, $minute, $second);
    }

    /** @return array{bool, bool} Is the month written first, and could it be either? */
    private function dateOrder(array $rows): array
    {
        $found = false;
        foreach ($rows as $cells) {
            foreach ($cells as $cell) {
                if (preg_match('#^(\d{1,2})[-/.](\d{1,2})[-/.](?:\d{4}|\d{2})\b#', $this->plain($cell), $m)) {
                    if ($m[1] > 12) {
                        return [false, false];
                    }
                    if ($m[2] > 12) {
                        return [true, false];
                    }
                    $found = true;
                }
            }
        }

        return [false, $found];
    }

    /** Arabic digits as Western ones, without invisible marks. */
    private function plain(string $cell): string
    {
        $cell = strtr($cell, array_combine(['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'], range('0', '9')));

        return trim(preg_replace('/[\x{200E}\x{200F}\x{202A}-\x{202E}]/u', '', str_replace("\u{A0}", ' ', $cell)));
    }
}
