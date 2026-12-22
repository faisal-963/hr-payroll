<?php

namespace Tests\Unit;

use App\Services\Imports\PunchFileParser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class PunchFileParserTest extends TestCase
{
    /** @return iterable<string, array{list<list<string>>, list<string>}> rows → "code time" */
    public static function files(): iterable
    {
        $one = ['12 2026-03-17 08:59:03'];

        yield 'text log of the device' => [[['12', '2026-03-17 08:59:03', '1', '0', '1', '0']], $one];
        yield 'date and time apart, no header' => [[['12', 'Ahmad', '2026-03-17', '08:59:03']], $one];
        yield 'header with date and time' => [[['AC-No.', 'Name', 'Date', 'Time'], ['12', 'Ahmad', '17/03/2026', '08:59:03']], $one];
        yield 'one column for both' => [[['Name', 'User ID', 'Date/Time', 'State'], ['Ahmad', '12', '2026/03/17 8:59:03 AM', 'In']], $one];
        yield 'Arabic header, digits and afternoon' => [
            [['رقم الموظف', 'الاسم', 'التاريخ', 'الوقت'], ['١٢', 'أحمد', '٢٠٢٦-٠٣-١٧', '٠٥:٠٢ م']], ['12 2026-03-17 17:02:00'],
        ];
        yield 'one row a day with in and out' => [
            [['ID', 'Date', 'Clock In', 'Clock Out'], ['12', '2026-03-17', '09:00', '17:05'], ['12', '2026-03-18', '09:01', '']],
            ['12 2026-03-17 09:00:00', '12 2026-03-17 17:05:00', '12 2026-03-18 09:01:00'],
        ];
        yield 'Excel numbers' => [[['No.', 'DateTime'], ['12', '46098.375']], ['12 2026-03-17 09:00:00']];
        yield 'Excel numbers in two columns' => [[['No.', 'Date', 'Time'], ['12', '46098', '0.375']], ['12 2026-03-17 09:00:00']];
        yield 'title rows above the header' => [[['Attendance report'], ['No.', 'Date', 'Time'], ['12', '2026-03-17', '08:59:03']], $one];
        yield 'midnight and noon' => [
            [['ID', 'Time'], ['1', '2026-03-17 12:05 AM'], ['1', '2026-03-17 12:05 PM']], ['1 2026-03-17 00:05:00', '1 2026-03-17 12:05:00'],
        ];
    }

    #[Test, DataProvider('files')]
    public function it_understands_the_layouts_devices_use(array $rows, array $expected): void
    {
        $result = (new PunchFileParser)->parse(self::numbered($rows));

        $this->assertSame($expected, array_map(fn (array $p) => "{$p['code']} {$p['at']}", $result['punches']));
        $this->assertSame([], $result['unreadable']);
    }

    #[Test]
    public function rows_it_cannot_read_are_reported_with_their_line(): void
    {
        $result = (new PunchFileParser)->parse(self::numbered([['12', '2026-03-17 08:59'], ['12', '2026-02-30 08:59'], ['12', '2026-03-17'], ['12', '2026-03-17 25:00']]));

        $this->assertCount(1, $result['punches']);
        $this->assertSame([2, 3, 4], array_column($result['unreadable'], 'line'));
    }

    #[Test]
    public function the_order_of_day_and_month_comes_from_the_file_or_from_the_user(): void
    {
        $parse = fn (array $dates, ?bool $monthFirst = null) => (new PunchFileParser)->parse(
            self::numbered(array_map(fn (string $date) => ['1', "{$date} 09:00"], $dates)), $monthFirst,
        );

        $american = $parse(['03/04/2026', '03/25/2026']);
        $this->assertSame(['2026-03-04 09:00:00', '2026-03-25 09:00:00'], array_column($american['punches'], 'at'));
        $this->assertFalse($american['ambiguous']);

        $unclear = $parse(['03/04/2026']);
        $this->assertTrue($unclear['ambiguous']);
        $this->assertSame('2026-04-03 09:00:00', $unclear['punches'][0]['at']);
        $this->assertSame('2026-03-04 09:00:00', $parse(['03/04/2026'], true)['punches'][0]['at']);
    }

    /** @return array<int, list<string>> */
    private static function numbered(array $rows): array
    {
        return array_combine(range(1, count($rows)), $rows);
    }
}
