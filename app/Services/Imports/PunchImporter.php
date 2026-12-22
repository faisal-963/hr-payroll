<?php

namespace App\Services\Imports;

use App\Models\Employee;
use App\Models\Punch;
use App\Models\PunchImport;
use App\Models\User;
use App\Services\Payroll\PayrollLock;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * First a preview that changes nothing, then the same file again to save it. Both go through analyse(),
 * so what the preview promised is what gets saved.
 */
class PunchImporter
{
    private const SHOWN = 20; // problem lines in the answer; the counts are always complete

    public function __construct(
        private PunchFileReader $reader,
        private PunchFileParser $parser,
        private PayrollLock $lock,
    ) {}

    /** @return array<string, mixed> */
    public function preview(UploadedFile $file, ?bool $monthFirst): array
    {
        ['new' => $new, 'summary' => $summary] = $this->analyse($file, $monthFirst);

        return $summary + ['added' => count($new)];
    }

    public function import(UploadedFile $file, ?bool $monthFirst, User $user): PunchImport
    {
        return DB::transaction(function () use ($file, $monthFirst, $user) {
            ['new' => $new, 'summary' => $summary] = $this->analyse($file, $monthFirst);
            if ($new === []) {
                throw ValidationException::withMessages(['file' => [__('messages.imports.nothing_new')]]);
            }

            $import = PunchImport::create([
                'user_id' => $user->id,
                'filename' => mb_substr($file->getClientOriginalName(), 0, 255),
                'added' => count($new),
                'duplicates' => $summary['duplicates'],
                'skipped' => $summary['unknown_count'] + $summary['unreadable_count'] + $summary['closed'] + $summary['future'],
                'first_day' => $summary['first_day'],
                'last_day' => $summary['last_day'],
            ]);
            $stamps = ['punch_import_id' => $import->id, 'created_at' => now(), 'updated_at' => now()];
            foreach (array_chunk($new, 500) as $chunk) {
                Punch::insertOrIgnore(array_map(fn (array $punch) => $punch + $stamps, $chunk));
            }

            return $import;
        });
    }

    /** Removes the file's fingerprints again. */
    public function undo(PunchImport $import): void
    {
        $first = $import->punches()->min('punched_at');
        if ($first !== null) {
            $this->lock->ensureOpen($first);
        }

        $import->delete(); // its punches go with it
    }

    /** @return array{new: list<array{employee_id: int, punched_at: string}>, summary: array<string, mixed>} */
    private function analyse(UploadedFile $file, ?bool $monthFirst): array
    {
        $parsed = $this->parser->parse($this->reader->rows($file), $monthFirst);
        $punches = $parsed['punches'];

        // "0012" on the device is employee 12.
        $people = Employee::pluck('id', 'code')->mapWithKeys(fn (int $id, string|int $code) => [self::code((string) $code) => $id])->all();
        $now = now()->addMinutes(10)->format('Y-m-d H:i:s'); // the clocks of the device and the server may differ a little

        $new = $unknown = [];
        $closed = $future = $duplicates = 0;
        foreach ($punches as ['code' => $code, 'at' => $at]) {
            $id = $people[self::code($code)] ?? null;
            if ($id === null) {
                $unknown[$code] = ($unknown[$code] ?? 0) + 1;
            } elseif ($at > $now) {
                $future++;
            } elseif ($this->isClosed(substr($at, 0, 7))) {
                $closed++;
            } elseif (isset($new["{$id} {$at}"])) {
                $duplicates++;
            } else {
                $new["{$id} {$at}"] = ['employee_id' => $id, 'punched_at' => $at];
            }
        }

        $days = array_map(fn (array $punch) => substr($punch['punched_at'], 0, 10), array_values($new));
        if ($new !== []) {
            $existing = Punch::whereIn('employee_id', array_unique(array_column($new, 'employee_id')))
                ->whereBetween('punched_at', [min($days).' 00:00:00', max($days).' 23:59:59'])
                ->toBase()->get(['employee_id', 'punched_at']);
            foreach ($existing as $punch) {
                $key = "{$punch->employee_id} {$punch->punched_at}";
                if (isset($new[$key])) {
                    unset($new[$key]);
                    $duplicates++;
                }
            }
        }

        arsort($unknown);

        return ['new' => array_values($new), 'summary' => [
            'total' => count($punches),
            'duplicates' => $duplicates,
            'closed' => $closed,
            'future' => $future,
            'unknown_count' => array_sum($unknown),
            'unknown' => array_map(fn (string|int $code, int $count) => ['code' => (string) $code, 'count' => $count], array_keys(array_slice($unknown, 0, self::SHOWN, true)), array_slice($unknown, 0, self::SHOWN)),
            'unreadable_count' => count($parsed['unreadable']),
            'unreadable' => array_slice($parsed['unreadable'], 0, self::SHOWN),
            'employees' => count(array_unique(array_column($new, 'employee_id'))),
            'first_day' => $days ? min($days) : null,
            'last_day' => $days ? max($days) : null,
            'ambiguous_dates' => $parsed['ambiguous'],
            'month_first' => $parsed['month_first'],
        ]];
    }

    /** @var array<string, bool> */
    private array $closedMonths = [];

    private function isClosed(string $month): bool
    {
        return $this->closedMonths[$month] ??= $this->lock->isClosed($month);
    }

    private static function code(string $code): string
    {
        return ltrim($code, '0') ?: '0';
    }
}
