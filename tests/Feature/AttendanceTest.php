<?php

namespace Tests\Feature;

use App\Models\Punch;
use App\Models\PunchImport;
use App\Models\Shift;
use App\Models\ShiftAssignment;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use ZipArchive;

class AttendanceTest extends HrTestCase
{
    private function night(): Shift
    {
        return Shift::create(['name' => 'Night', 'starts_at' => '22:00', 'ends_at' => '06:00', 'break_minutes' => 0, 'grace_minutes' => 10, 'work_days' => [0, 1, 2, 3, 4]]);
    }

    private function file(string $content, string $name = 'attlog.dat'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, $content);
    }

    #[Test]
    public function every_day_of_the_month_gets_its_state(): void
    {
        $this->punch($this->worker, '2026-03-15 09:30', '2026-03-15 16:00', '2026-03-16 09:00', '2026-03-18 09:05');

        $states = collect($this->as($this->worker)->getJson("/api/employees/{$this->worker->id}/attendance?month=2026-03")->assertOk()
            ->assertJsonCount(31, 'data.days')->json('data.days'))->pluck('status', 'date');

        $this->assertSame(
            ['present', 'incomplete', 'absent', 'working', 'upcoming', 'rest'],
            $states->only(['2026-03-15', '2026-03-16', '2026-03-17', '2026-03-18', '2026-03-19', '2026-03-20'])->values()->all(),
        );
        $day = $this->dayOf($this->worker, '2026-03-15');
        $this->assertSame([30, 60, '09:30', '16:00'], [$day['late'], $day['early'], $day['in'], $day['out']]);
    }

    #[Test]
    public function days_before_the_start_and_after_the_end_do_not_count(): void
    {
        $this->worker->update(['hired_on' => '2026-03-10', 'left_on' => '2026-03-16']);

        $totals = $this->as($this->hr)->getJson("/api/employees/{$this->worker->id}/attendance?month=2026-03")->json('data.totals');

        $this->assertSame([7, 5], [$totals['employed_days'], $totals['absent']]); // Tue 10, Wed, Thu, Sun, Mon 16
    }

    #[Test]
    public function a_night_shift_keeps_the_departure_of_the_next_morning(): void
    {
        $this->worker->update(['shift_id' => $this->night()->id]);
        $this->punch($this->worker, '2026-03-15 21:55', '2026-03-16 06:10', '2026-03-16 22:20', '2026-03-17 05:45');

        $this->assertSame(['present', '21:55', '06:10', 0], array_values(array_intersect_key($this->dayOf($this->worker, '2026-03-15'), array_flip(['status', 'in', 'out', 'late']))));
        $second = $this->dayOf($this->worker, '2026-03-16');
        $this->assertSame([20, 15], [$second['late'], $second['early']]);
        $this->assertSame('upcoming', $this->dayOf($this->worker, '2026-03-18')['status']);
    }

    #[Test]
    public function an_assignment_changes_the_shift_for_a_while(): void
    {
        $this->as($this->hr)->postJson('/api/shift-assignments', [
            'shift_id' => $this->night()->id, 'employee_ids' => [$this->worker->id, $this->helper->id], 'starts_on' => '2026-03-15', 'ends_on' => '2026-03-16',
        ])->assertCreated();
        $this->punch($this->worker, '2026-03-12 09:00', '2026-03-12 17:00', '2026-03-15 22:00', '2026-03-16 06:00', '2026-03-16 22:00', '2026-03-17 06:00');

        $this->assertSame('Night', $this->dayOf($this->worker, '2026-03-16')['shift']['name']);
        $this->assertSame(['present', 0, 0], array_values(array_intersect_key($this->dayOf($this->worker, '2026-03-16'), array_flip(['status', 'late', 'early']))));
        $this->assertSame('Morning', $this->dayOf($this->worker, '2026-03-17')['shift']['name']);
        $this->assertSame('absent', $this->dayOf($this->worker, '2026-03-17')['status']);

        $this->getJson('/api/shift-assignments')->assertJsonCount(2, 'data');
        $this->deleteJson('/api/shift-assignments/'.ShiftAssignment::first()->id)->assertNoContent();
        $this->assertSame('Morning', $this->dayOf($this->worker, '2026-03-16')['shift']['name']);
        $this->deleteJson("/api/shifts/{$this->worker->shift_id}")->assertConflict();
    }

    #[Test]
    public function a_holiday_is_not_an_absence(): void
    {
        $this->assertSame('absent', $this->dayOf($this->worker, '2026-03-16')['status']);
        $id = $this->as($this->hr)->postJson('/api/holidays', ['date' => '2026-03-16', 'name' => 'Holiday'])->assertCreated()->json('data.0.id');
        $this->postJson('/api/holidays', ['date' => '2026-03-16', 'name' => 'Again'])->assertUnprocessable();

        $this->assertSame(['holiday', 'Holiday'], array_values(array_intersect_key($this->dayOf($this->worker, '2026-03-16'), array_flip(['status', 'holiday']))));
        $this->deleteJson("/api/holidays/{$id}")->assertNoContent();
        $this->assertSame('absent', $this->dayOf($this->worker, '2026-03-16')['status']);

        // Several days at once, unless one of them is taken.
        $this->postJson('/api/holidays', ['date' => '2026-03-22', 'last_date' => '2026-03-24', 'name' => 'Feast'])->assertCreated()->assertJsonCount(3, 'data');
        $this->postJson('/api/holidays', ['date' => '2026-03-21', 'last_date' => '2026-03-22', 'name' => 'x'])->assertUnprocessable();
        $this->getJson('/api/holidays?year=2026')->assertJsonCount(3, 'data');
    }

    #[Test]
    public function people_who_work_from_home_are_not_absent(): void
    {
        $this->worker->update(['work_mode' => 'remote']);
        $this->helper->update(['work_mode' => 'hybrid']);
        $this->punch($this->helper, '2026-03-16 09:30', '2026-03-16 17:00');

        $this->assertSame(['present', null], array_values(array_intersect_key($this->dayOf($this->worker, '2026-03-16'), array_flip(['status', 'in']))));
        $this->assertSame('rest', $this->dayOf($this->worker, '2026-03-13')['status']);
        $this->assertSame('working', $this->dayOf($this->worker, '2026-03-18')['status']); // it is noon
        $this->assertSame('upcoming', $this->dayOf($this->worker, '2026-03-19')['status']);
        // Hybrid: in the office the times count as for everybody else, at home they cannot.
        $this->assertSame(30, $this->dayOf($this->helper, '2026-03-16')['late']);
        $this->assertSame('present', $this->dayOf($this->helper, '2026-03-17')['status']);
    }

    #[Test]
    public function a_shift_can_be_flexible_or_have_steps_for_lateness(): void
    {
        $shift = ['name' => 'Morning', 'starts_at' => '09:00', 'ends_at' => '17:00', 'break_minutes' => 0, 'grace_minutes' => 10, 'work_days' => [0, 1, 2, 3, 4]];
        $url = "/api/shifts/{$this->worker->shift_id}";
        $this->punch($this->worker, '2026-03-16 11:00', '2026-03-16 18:00');

        $this->as($this->hr)->putJson($url, $shift + ['is_flexible' => false, 'late_steps' => [['after' => 60, 'minutes' => 240]]])->assertOk();
        $day = $this->dayOf($this->worker, '2026-03-16');
        $this->assertSame([120, 240], [$day['late'], $day['charged']]);

        $this->putJson($url, $shift + ['is_flexible' => true])->assertOk();
        $day = $this->dayOf($this->worker, '2026-03-16');
        $this->assertSame([0, 60, 60], [$day['late'], $day['early'], $day['charged']]); // seven hours instead of eight
        $this->putJson($url, $shift + ['is_flexible' => false, 'late_steps' => [['after' => 0, 'minutes' => 1]]])->assertUnprocessable();
    }

    #[Test]
    public function hr_adds_a_missed_fingerprint_and_removes_a_wrong_one(): void
    {
        $this->punch($this->worker, '2026-03-16 09:00');
        $this->as($this->hr)->postJson('/api/punches', ['employee_id' => $this->worker->id, 'punched_at' => '2026-03-16T17:00'])->assertCreated();

        $day = $this->dayOf($this->worker, '2026-03-16');
        $this->assertSame('present', $day['status']);
        $this->deleteJson("/api/punches/{$day['punches'][1]['id']}")->assertNoContent();
        $this->assertSame('incomplete', $this->dayOf($this->worker, '2026-03-16')['status']);

        $this->postJson('/api/punches', ['employee_id' => $this->worker->id, 'punched_at' => '2026-03-19T09:00'])->assertUnprocessable(); // tomorrow
    }

    #[Test]
    public function a_file_is_shown_first_and_saved_second(): void
    {
        $log = implode("\n", [
            "  11\t2026-03-16 08:58:11\t1\t0\t1\t0",
            "  0011\t2026-03-16 17:02:40\t1\t1\t1\t0", // the same person, written with zeros
            "  12\t2026-03-16 09:01:00\t1\t0\t1\t0",
            "  12\t2026-03-16 09:01:00\t1\t0\t1\t0", // twice
            "  99\t2026-03-16 09:01:00\t1\t0\t1\t0", // nobody
            "  12\tbroken",
            "  12\t2027-03-16 09:01:00\t1\t0\t1\t0", // the clock of the device was wrong
        ]);
        $this->as($this->hr)->post('/api/punch-imports/preview', ['file' => $this->file($log)])->assertOk()->assertJson(['data' => [
            'total' => 6, 'added' => 3, 'duplicates' => 1, 'unknown_count' => 1, 'unknown' => [['code' => '99', 'count' => 1]], 'unreadable_count' => 1,
            'unreadable' => [['line' => 6]], 'future' => 1, 'closed' => 0, 'employees' => 2, 'first_day' => '2026-03-16', 'last_day' => '2026-03-16',
        ]]);
        $this->assertSame(0, Punch::count());

        $id = $this->post('/api/punch-imports', ['file' => $this->file($log)])->assertCreated()->assertJsonPath('data.added', 3)->assertJsonPath('data.skipped', 3)->json('data.id');
        $this->assertSame('17:02', $this->dayOf($this->worker, '2026-03-16')['out']);

        // The same file again adds nothing.
        $this->postJson('/api/punch-imports', ['file' => $this->file($log)])->assertUnprocessable()->assertJsonValidationErrorFor('file');

        $this->getJson('/api/punch-imports')->assertJsonCount(1, 'data')->assertJsonPath('data.0.filename', 'attlog.dat');
        $this->deleteJson("/api/punch-imports/{$id}")->assertNoContent();
        $this->assertSame([0, 0], [Punch::count(), PunchImport::count()]);
    }

    #[Test]
    public function csv_excel_and_old_windows_files_work_too(): void
    {
        $this->as($this->hr);
        $preview = fn (UploadedFile $file) => $this->post('/api/punch-imports/preview', ['file' => $file])->assertOk()->json('data.added');

        $this->assertSame(2, $preview($this->file("\xEF\xBB\xBFرقم الموظف;التاريخ;دخول;خروج\r\n11;16/03/2026;09:00;17:00\r\n", 'day.csv')));
        $this->assertSame(1, $preview($this->file("\xFF\xFE".mb_convert_encoding("No.\tName\tDate/Time\n11\tأحمد\t2026-03-16 09:00\n", 'UTF-16LE'), 'unicode.txt')));
        $this->assertSame(1, $preview($this->file(iconv('UTF-8', 'Windows-1256', "الرقم,الاسم,التاريخ,الوقت\n11,أحمد,2026-03-16,09:00\n"), 'old.csv')));
        $this->assertSame(2, $preview($this->xlsx()));
    }

    #[Test]
    public function files_that_are_not_what_they_say_are_refused(): void
    {
        $this->as($this->hr);
        foreach ([$this->file('MZ', 'virus.exe'), $this->file('not a zip', 'a.xlsx'), $this->file("\xD0\xCF\x11\xE0\0\0\0", 'renamed.csv'), $this->file("\n\n", 'empty.txt')] as $file) {
            $this->postJson('/api/punch-imports/preview', ['file' => $file])->assertUnprocessable()->assertJsonValidationErrorFor('file');
        }
        $this->postJson('/api/punch-imports/preview')->assertUnprocessable();
    }

    #[Test]
    public function the_month_of_many_people_needs_few_queries(): void
    {
        foreach (range(20, 34) as $code) {
            $this->punch($this->person((string) $code), '2026-03-16 09:00', '2026-03-16 17:00');
        }
        $this->as($this->hr);

        DB::enableQueryLog();
        $this->getJson('/api/attendance?month=2026-03')->assertOk()->assertJsonCount(19, 'data')->assertJsonPath('meta.total', 19)->assertJsonPath('meta.is_closed', false);

        $this->assertLessThan(16, count(DB::getQueryLog()));
    }

    /** What Excel itself writes: shared strings, dates as numbers, and no cell where nothing is. */
    private function xlsx(): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);
        $zip->addFromString('xl/sharedStrings.xml', '<?xml version="1.0"?><sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><si><t>No.</t></si><si><t>Name</t></si><si><r><t>Date/</t></r><r><t>Time</t></r></si></sst>');
        $zip->addFromString('xl/worksheets/sheet1.xml', '<?xml version="1.0"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'
            .'<row r="1"><c r="A1" t="s"><v>0</v></c><c r="B1" t="s"><v>1</v></c><c r="C1" t="s"><v>2</v></c></row>'
            .'<row r="2"><c r="A2"><v>11</v></c><c r="C2"><v>46097.375</v></c></row>'
            .'<row r="3"><c r="A3" t="inlineStr"><is><t>11</t></is></c><c r="C3" t="inlineStr"><is><t>2026-03-16 17:00</t></is></c></row></sheetData></worksheet>');
        $zip->close();

        return new UploadedFile($path, 'export.xlsx', null, null, true);
    }
}
