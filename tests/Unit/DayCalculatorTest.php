<?php

namespace Tests\Unit;

use App\Enums\DayStatus;
use App\Services\Attendance\DayCalculator;
use App\Services\Attendance\DayResult;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/** The shift here is 09:00–17:00 (540–1020) with 30 minutes of break and 10 of grace, unless a test says otherwise. */
class DayCalculatorTest extends TestCase
{
    private function day(array $punches, array $permissions = [], int $overtime = 0, ?DayStatus $off = null): DayResult
    {
        return (new DayCalculator)->calculate(540, 1020, 30, 10, $punches, $permissions, $overtime, $off);
    }

    #[Test]
    public function a_full_day_is_present_without_the_break(): void
    {
        $day = $this->day([540, 720, 750, 1020]); // the two in the middle do not matter

        $this->assertEquals(new DayResult(DayStatus::Present, 540, 1020, worked: 450), $day);
    }

    #[Test]
    public function no_fingerprint_is_an_absence_and_one_is_incomplete(): void
    {
        $this->assertSame(DayStatus::Absent, $this->day([])->status);

        $day = $this->day([600]);
        $this->assertSame(DayStatus::Incomplete, $day->status);
        $this->assertSame([0, 0, 0], [$day->late, $day->early, $day->worked]); // nothing is taken off for it
    }

    /** @return iterable<string, array{int, int, int, int}> in, out, late, early */
    public static function edges(): iterable
    {
        yield 'within the grace time' => [550, 1020, 0, 0];
        yield 'one minute more, and all of it counts' => [551, 1020, 11, 0];
        yield 'before the start' => [520, 1020, 0, 0];
        yield 'left early' => [540, 1000, 0, 20];
        yield 'came and left before the shift: a day, not more' => [400, 500, 0, 450];
        yield 'came after it was over' => [1100, 1200, 450, 0];
    }

    #[Test, DataProvider('edges')]
    public function lateness_and_leaving_early(int $in, int $out, int $late, int $early): void
    {
        $day = $this->day([$in, $out]);

        $this->assertSame([$late, $early], [$day->late, $day->early]);
    }

    #[Test]
    public function an_approved_permission_covers_its_own_time_only(): void
    {
        $this->assertSame(0, $this->day([600, 1020], [[540, 600]])->late);
        $this->assertSame(30, $this->day([630, 1020], [[540, 600]])->late);
        $this->assertSame(0, $this->day([540, 960], [[960, 1020]])->early);
        // Two that overlap do not cover the same minute twice.
        $this->assertSame(20, $this->day([620, 1020], [[540, 600], [560, 590]])->late);
        // Permission in the morning, late in the evening: one does not help the other.
        $this->assertSame(60, $this->day([540, 960], [[540, 600]])->early);
    }

    #[Test]
    public function overtime_is_the_smaller_of_what_was_approved_and_what_was_worked(): void
    {
        $this->assertSame([90, 0], [$this->day([540, 1110])->extra, $this->day([540, 1110])->overtime]);
        $this->assertSame(60, $this->day([540, 1110], overtime: 60)->overtime);
        $this->assertSame(90, $this->day([540, 1110], overtime: 120)->overtime);
    }

    #[Test]
    public function on_a_day_off_everything_worked_is_extra(): void
    {
        $day = $this->day([540, 660], overtime: 300, off: DayStatus::Holiday);

        $this->assertSame([DayStatus::Holiday, 120, 120, 0], [$day->status, $day->extra, $day->overtime, $day->late]);
        $this->assertSame(DayStatus::Rest, $this->day([], off: DayStatus::Rest)->status);
    }

    #[Test]
    public function a_night_shift_goes_past_midnight(): void
    {
        $day = (new DayCalculator)->calculate(1320, 1800, 0, 10, [1335, 1790]); // 22:15 to 05:50

        $this->assertSame([15, 10, 455], [$day->late, $day->early, $day->worked]);
    }
}
