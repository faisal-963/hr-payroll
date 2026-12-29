<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Enums\WorkMode;
use App\Models\Adjustment;
use App\Models\Department;
use App\Models\DocumentType;
use App\Models\Employee;
use App\Models\Equipment;
use App\Models\Holiday;
use App\Models\Policy;
use App\Models\Position;
use App\Models\Punch;
use App\Models\PunchImport;
use App\Models\Shift;
use App\Models\ShiftAssignment;
use App\Models\User;
use App\Models\Vacancy;
use App\Services\Attendance\ShiftCalendar;
use App\Services\Payroll\PayrollService;
use App\Services\Requests\RequestService;
use App\Support\Month;
use App\Support\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

/**
 * A small factory with about four months of history that ends today, so the demo always looks alive:
 * two months are paid, last month is ready to be closed, and this month is running.
 * Every person and number is invented. All demo accounts use the password "password".
 */
class DatabaseSeeder extends Seeder
{
    private CarbonImmutable $now;

    /** @var array<string, Employee> by code */
    private array $people = [];

    private User $hr;

    public function run(): void
    {
        mt_srand(963); // the same "random" company every time
        $this->now = CarbonImmutable::now();
        $firstMonth = Month::add(Month::current(), -3);
        app(Settings::class)->save(['company_name' => 'Barada Furniture', 'first_month' => $firstMonth, 'insurance_percent' => '7.00', 'carry_over_days' => 5]);

        $shifts = $this->shifts();
        $this->structure($shifts);
        $this->holidays();
        $this->documents();
        $this->policies();
        ShiftAssignment::create([
            'employee_id' => $this->people['109']->id, 'shift_id' => $shifts['Evening']->id,
            'starts_on' => $this->now->startOfWeek(0), 'ends_on' => $this->now->startOfWeek(0)->addDays(13),
        ]);
        $this->requests();
        $this->fingerprints($firstMonth);
        $this->missedFingerprint();
        $this->adjustments($firstMonth);
        $this->recruitment();
        $this->equipment();

        $payroll = app(PayrollService::class);
        foreach ([$firstMonth, Month::add($firstMonth, 1)] as $month) {
            $this->at(Month::add($month, 1).'-02 10:00', function () use ($payroll, $month) {
                $payroll->close($month, $this->hr);
                $payroll->markPaid($month, now()->toDateString());
            });
        }
    }

    /** @return array<string, Shift> */
    private function shifts(): array
    {
        $shifts = [];
        foreach ([['Morning', '08:00', '16:00'], ['Evening', '16:00', '00:00'], ['Night', '22:00', '06:00']] as [$name, $from, $to]) {
            $shifts[$name] = Shift::create([
                'name' => $name, 'starts_at' => $from, 'ends_at' => $to, 'break_minutes' => 30, 'grace_minutes' => 10, 'work_days' => [0, 1, 2, 3, 4],
            ]);
        }
        $shifts['Night']->update(['late_steps' => [['after' => 15, 'minutes' => 30], ['after' => 30, 'minutes' => 60]]]);
        $shifts['Flexible'] = Shift::create([
            'name' => 'Flexible', 'starts_at' => '08:00', 'ends_at' => '16:00', 'break_minutes' => 30, 'grace_minutes' => 10, 'work_days' => [0, 1, 2, 3, 4], 'is_flexible' => true,
        ]);

        return $shifts;
    }

    /** @param array<string, Shift> $shifts */
    private function structure(array $shifts): void
    {
        $positions = [];
        foreach ([
            'Management' => [null, ['General Manager' => 1]],
            'Human Resources' => ['Management', ['HR Manager' => 1]],
            'Production' => ['Management', ['Production Manager' => 1, 'Team Leader' => 2, 'Technician' => 6]],
            'Quality' => ['Production', ['Quality Inspector' => 2]],
            'Sales' => ['Management', ['Sales Manager' => 1, 'Sales Representative' => 3]],
            'Warehouse' => ['Management', ['Warehouse Supervisor' => 1, 'Driver' => 2]],
        ] as $name => [$parent, $titles]) {
            $department = Department::create(['name' => $name, 'parent_id' => $parent ? Department::where('name', $parent)->value('id') : null]);
            foreach ($titles as $title => $headcount) {
                $positions[$title] = Position::create(['department_id' => $department->id, 'title' => $title, 'headcount' => $headcount]);
            }
        }

        // code, name, position, manager's code, shift, years here, basic, allowances, account
        foreach ([
            ['101', 'Samir Haddad', 'General Manager', null, 'Morning', 9, 2600, 400, null],
            ['102', 'Rana Khoury', 'HR Manager', '101', 'Morning', 6, 1500, 150, 'hr'],
            ['103', 'Omar Saleh', 'Production Manager', '101', 'Morning', 7, 1700, 200, 'manager'],
            ['104', 'Layal Nassar', 'Sales Manager', '101', 'Flexible', 5, 1600, 250, null],
            ['105', 'Karim Aziz', 'Team Leader', '103', 'Morning', 4, 1100, 100, null],
            ['106', 'Yousef Darwish', 'Team Leader', '103', 'Night', 4, 1100, 180, null],
            ['107', 'Hadi Mansour', 'Technician', '105', 'Morning', 2, 800, 50, 'employee'],
            ['108', 'Nour Sabbagh', 'Technician', '105', 'Morning', 3, 820, 50, null],
            ['109', 'Fadi Issa', 'Technician', '105', 'Morning', 1, 760, 50, null],
            ['110', 'Majd Rahal', 'Technician', '106', 'Night', 2, 800, 120, null],
            ['111', 'Tarek Younes', 'Technician', '106', 'Night', 0, 740, 120, null],
            ['112', 'Dima Sheikh', 'Quality Inspector', '103', 'Morning', 3, 900, 60, null],
            ['113', 'Maya Barakat', 'Sales Representative', '104', 'Flexible', 2, 850, 120, null],
            ['114', 'Ziad Halabi', 'Sales Representative', '104', 'Morning', 1, 820, 120, null],
            ['115', 'Bassel Khatib', 'Warehouse Supervisor', '101', 'Morning', 5, 950, 80, null],
            ['116', 'Anas Qasim', 'Driver', '115', 'Morning', 2, 700, 100, null],
        ] as [$code, $name, $title, $manager, $shift, $years, $basic, $allowances, $account]) {
            $hired = $years ? $this->now->subYears($years)->startOfMonth() : $this->now->subMonthsNoOverflow(2)->setDay(11);
            $employee = Employee::create([
                'code' => $code, 'name' => $name, 'email' => strtolower(str_replace(' ', '.', $name)).'@example.com', 'phone' => '+963 900 000 '.$code,
                'position_id' => $positions[$title]->id, 'manager_id' => $manager ? $this->people[$manager]->id : null, 'shift_id' => $shifts[$shift]->id, 'hired_on' => $hired,
                'work_mode' => ['104' => WorkMode::Hybrid, '113' => WorkMode::Remote][$code] ?? WorkMode::OnSite,
                'bank_name' => 'Demo Bank', 'bank_account' => "DEMO-0000-0{$code}",
            ]);
            $employee->salaries()->create(['from_month' => $hired->format('Y-m'), 'basic' => $basic * 100, 'allowances' => $allowances * 100]);

            if ($account) {
                $user = User::create([
                    'name' => $name, 'email' => "{$account}@example.com", 'password' => Hash::make('password'), 'role' => $account === 'hr' ? Role::Hr : Role::Employee,
                ]);
                $employee->user()->associate($user)->save();
            }
            $this->people[$code] = $employee;
        }
        $this->hr = $this->people['102']->user;
        $this->formerEmployees($positions, $shifts['Evening']);
        // A raise, to show that the months before it keep the old salary.
        $this->people['108']->salaries()->create(['from_month' => Month::current(), 'basic' => 90000, 'allowances' => 5000]);
    }

    /** Two people who have left. One of them still has things of the company. */
    private function formerEmployees(array $positions, Shift $shift): void
    {
        foreach ([
            ['117', 'Lina Azar', 'Quality Inspector', '103', $this->now->subYears(3)->startOfMonth(), $this->now->subMonthsNoOverflow(5)->endOfMonth(), 880],
            ['118', 'Sami Daher', 'Driver', '115', $this->now->subMonthsNoOverflow(10)->startOfMonth(), $this->now->subMonthsNoOverflow(1)->setDay(20), 700],
        ] as [$code, $name, $title, $manager, $hired, $left, $basic]) {
            $this->people[$code] = Employee::create([
                'code' => $code, 'name' => $name, 'phone' => "+963 900 000 {$code}", 'position_id' => $positions[$title]->id, 'manager_id' => $this->people[$manager]->id,
                'shift_id' => $shift->id, 'hired_on' => $hired, 'left_on' => $left,
            ]);
            $this->people[$code]->salaries()->create(['from_month' => $hired->format('Y-m'), 'basic' => $basic * 100, 'allowances' => 0]);
        }
    }

    /** What people have from the company. The van had another driver before, and one thing is in the store. */
    private function equipment(): void
    {
        // name, kind, serial, then who had it: code, days ago, days ago returned (or null), note at the return
        foreach ([
            ['Laptop 14"', 'computer', 'LT-2041', [['102', 400, null, null]]],
            ['Laptop 14"', 'computer', 'LT-2042', [['104', 380, null, null]]],
            ['Laptop 15"', 'computer', 'LT-2057', [['117', 500, 150, 'Battery is weak'], ['113', 140, null, null]]],
            ['Laptop 15"', 'computer', 'LT-2058', []],
            ['Phone with company number', 'phone', 'PH-0311', [['114', 300, null, null]]],
            ['Phone with company number', 'phone', 'PH-0312', [['118', 280, null, null]]],
            ['Delivery van', 'vehicle', 'VAN-7', [['116', 700, 290, 'Scratch on the left door'], ['118', 285, 45, null], ['116', 44, null, null]]],
            ['Warehouse key', 'key', 'K-03', [['115', 900, null, null]]],
            ['Warehouse key', 'key', 'K-04', [['118', 280, null, null]]],
            ['Cordless drill', 'tool', 'DR-118', [['107', 200, null, null]]],
            ['Cordless drill', 'tool', 'DR-119', [['110', 260, 90, null]]],
        ] as [$name, $kind, $serial, $handovers]) {
            $equipment = Equipment::create(['name' => $name, 'kind' => $kind, 'serial' => $serial]);
            foreach ($handovers as [$code, $given, $returned, $note]) {
                $equipment->handovers()->create([
                    'employee_id' => $this->people[$code]->id, 'given_on' => $this->now->subDays($given),
                    'returned_on' => $returned === null ? null : $this->now->subDays($returned), 'return_note' => $note,
                ]);
            }
        }
    }

    private function holidays(): void
    {
        foreach ([$this->now->year - 1, $this->now->year, $this->now->year + 1] as $year) {
            foreach (['01-01' => 'New Year’s Day', '05-01' => 'Labour Day', '12-25' => 'Christmas Day'] as $day => $name) {
                Holiday::create(['date' => "{$year}-{$day}", 'name' => $name]);
            }
        }
    }

    private function documents(): void
    {
        $types = [];
        foreach (['Contract' => true, 'Identity card' => true, 'Health card' => true, 'Passport' => false, 'Residence permit' => false, 'Driving licence' => false] as $name => $required) {
            $types[$name] = DocumentType::create(['name' => $name, 'is_required' => $required])->id;
        }

        // Most papers are fine; these few expire soon or have expired, and some people never brought theirs.
        $days = ['107' => ['Contract' => 12], '111' => ['Contract' => 21], '110' => ['Health card' => 27], '112' => ['Health card' => -9]];
        $missing = ['111' => ['Health card'], '114' => ['Health card'], '116' => ['Identity card', 'Health card']];
        foreach (Arr::except($this->people, ['117', '118']) as $code => $person) {
            foreach (['Contract' => 'C', 'Identity card' => 'ID', 'Health card' => 'H'] as $name => $prefix) {
                if (! in_array($name, $missing[$code] ?? [], true)) {
                    $person->documents()->create([
                        'document_type_id' => $types[$name], 'number' => "{$prefix}-2{$code}", 'expires_on' => $this->now->addDays($days[$code][$name] ?? 200 + (int) $code),
                    ]);
                }
            }
        }
        $this->people['116']->documents()->create(['document_type_id' => $types['Driving licence'], 'number' => 'DL-55810', 'expires_on' => $this->now->subDays(4)]);
    }

    private function policies(): void
    {
        foreach ([
            'Working hours' => "Work starts at the time of your shift. Up to 10 minutes later is fine; after that the delay is taken off.\nIf the device missed your fingerprint, send a request on the same day.",
            'Leave' => "Ask for annual leave at least three days ahead.\nWhoever is ill tells their manager in the morning and brings the doctor’s note on the first day back.",
            'Safety in the workshop' => 'Safety shoes and glasses are worn at every machine. Whoever sees something dangerous stops the machine first and asks later.',
            'Advances' => 'An advance can be up to two basic salaries and is paid back in instalments with the salary.',
        ] as $title => $body) {
            Policy::create(['title' => $title, 'body' => $body]);
        }
    }

    /** Somebody noticed that one of their fingerprints is missing and asks for it: a request that waits for the manager. */
    private function missedFingerprint(): void
    {
        $from = $this->now->subMonthsNoOverflow(1)->startOfMonth()->toDateString();
        $punch = Punch::whereIn('employee_id', Employee::whereNull('left_on')->whereHas('shift', fn ($q) => $q->where('name', 'Morning'))->select('id'))->where('punched_at', '>=', $from)
            ->selectRaw('employee_id, date(punched_at) as day, min(punched_at) as punched_at')->groupBy('employee_id')->groupByRaw('date(punched_at)')
            ->havingRaw('count(*) = 1 and date(min(punched_at)) < ?', [$this->now->toDateString()])->orderByDesc('day')->first();
        if ($punch !== null) {
            $code = Employee::find($punch->employee_id)->code;
            $this->request($code, ['kind' => 'punch', 'starts_on' => $punch->day, 'from_time' => '16:02', 'reason' => 'The device did not read it'], false, 0);
        }
    }

    /** Everything goes through the same service as in the app, on the day it would have happened. */
    private function requests(): void
    {
        $day = fn (int $days) => $this->workday($days)->toDateString();
        // Leave may not run into the next year, so around New Year it ends on 31 December.
        $leave = fn (int $from, int $to, string $type = 'annual', ?string $reason = null) => [
            'kind' => 'leave', 'leave_type' => $type, 'starts_on' => $day($from), 'reason' => $reason,
            'ends_on' => min(max($day($to), $day($from)), substr($day($from), 0, 4).'-12-31'),
        ];
        $overtime = fn (int $on, int $minutes) => ['kind' => 'overtime', 'starts_on' => $day($on), 'minutes' => $minutes, 'reason' => 'Urgent order'];

        foreach ([
            ['107', $leave(-62, -60, reason: 'Family visit')], ['112', $leave(-48, -47, 'sick')], ['113', $leave(-34, -31)], ['109', $leave(-40, -40, 'unpaid')],
            ['115', $leave(-20, -18)], ['114', $leave(-1, 2, reason: 'Travel')],
            ['108', $leave(-9, -8, 'sick')], ['113', $leave(3, 5, 'special', 'Wedding')], ['103', $leave(6, 9)], ['109', $leave(-4, -4, 'unpaid')],
            ['107', $overtime(-45, 120)], ['105', $overtime(-45, 120)], ['107', $overtime(-26, 90)], ['108', $overtime(-13, 60)],
            ['107', ['kind' => 'permission', 'starts_on' => $day(-24), 'from_time' => '08:00', 'to_time' => '09:30', 'reason' => 'Doctor']],
            ['110', ['kind' => 'advance', 'amount' => 60000, 'instalments' => 4, 'starts_on' => $this->now->subMonthsNoOverflow(2)->startOfMonth()->toDateString(), 'reason' => 'Rent']],
        ] as [$code, $data]) {
            $this->request($code, $data, true);
        }

        foreach ([
            ['107', $leave(12, 14, reason: 'Family event')], ['108', ['kind' => 'permission', 'starts_on' => $day(1), 'from_time' => '14:00', 'to_time' => '16:00', 'reason' => 'Bank']],
            ['105', $overtime(3, 120)], ['116', ['kind' => 'advance', 'amount' => 40000, 'instalments' => 2, 'starts_on' => $this->now->startOfMonth()->toDateString(), 'reason' => 'Car repair']],
        ] as [$code, $data]) {
            $this->request($code, $data, false);
        }
    }

    /** @param int $ahead how many days before the first day it was sent */
    private function request(string $code, array $data, bool $approve, int $ahead = 3): void
    {
        $service = app(RequestService::class);
        $employee = $this->people[$code]->load(['salaries', 'shift']);
        $sent = min($this->now->subDays(1)->toDateString(), CarbonImmutable::parse($data['starts_on'])->subDays($ahead)->toDateString());

        $request = $this->at("{$sent} ".($ahead ? '09:30' : '20:00'), fn () => $service->submit($employee, $data));
        if ($approve) {
            $this->at("{$sent} 13:00", fn () => $service->approve($request, $this->hr, null));
        }
    }

    /** One device file a month. The last three days of the warehouse come from a second device and wait in a file to try the import with. */
    private function fingerprints(string $firstMonth): void
    {
        $people = Employee::with('shift')->get();
        $from = $firstMonth.'-01';
        $today = $this->now->toDateString();
        $calendar = new ShiftCalendar($people, $from, $today);
        $away = DB::table('requests')->where('kind', 'leave')->where('status', 'approved')->get();
        $overtime = DB::table('requests')->where('kind', 'overtime')->where('status', 'approved')->get();
        $second = $this->workday(-3)->toDateString();

        $byMonth = $waiting = [];
        foreach (Month::range($from, $today) as $day) {
            foreach ($people as $person) {
                $onLeave = $away->contains(fn (object $r) => $r->employee_id === $person->id && $r->starts_on <= $day && $day <= $r->ends_on);
                if ($onLeave || $person->work_mode === WorkMode::Remote || ! $person->employedOn($day) || ! $calendar->isWorkingDay($person, $day)) {
                    continue;
                }
                $extra = (int) $overtime->first(fn (object $r) => $r->employee_id === $person->id && $r->starts_on === $day)?->minutes;
                $shift = $calendar->shift($person, $day);

                foreach ($this->dayOf($shift, $extra) as $minute) {
                    $at = CarbonImmutable::parse($day)->addMinutes($minute)->addSeconds(mt_rand(0, 59));
                    if ($at->isAfter($this->now)) {
                        continue;
                    }
                    if (in_array($person->code, ['115', '116'], true) && $day >= $second) {
                        $waiting[] = [$person->code, $at];
                    } else {
                        $byMonth[$at->format('Y-m')][] = ['employee_id' => $person->id, 'punched_at' => $at->format('Y-m-d H:i:s')];
                    }
                }
            }
        }

        foreach ($byMonth as $month => $punches) {
            $days = array_map(fn (array $punch) => substr($punch['punched_at'], 0, 10), $punches);
            $read = min($this->now, CarbonImmutable::parse(max($days))->addDay()->setTime(9, 0));
            $import = $this->at($read, fn () => PunchImport::create([
                'user_id' => $this->hr->id, 'filename' => "attlog-{$month}.dat", 'added' => count($punches), 'duplicates' => 0, 'skipped' => 0,
                'first_day' => min($days), 'last_day' => max($days),
            ]));
            foreach (array_chunk($punches, 300) as $chunk) {
                Punch::insert(array_map(fn (array $punch) => $punch + ['punch_import_id' => $import->id, 'created_at' => $read, 'updated_at' => $read], $chunk));
            }
        }

        Storage::disk('local')->put('demo/attlog-warehouse.dat', implode('', array_map(
            fn (array $punch) => str_pad($punch[0], 9, ' ', STR_PAD_LEFT)."\t".$punch[1]->format('Y-m-d H:i:s')."\t1\t0\t1\t0\r\n", $waiting,
        )));
    }

    /** @return list<int> Mostly punctual people, now and then late, absent, or with a finger that was not read. */
    private function dayOf(Shift $shift, int $extra): array
    {
        $luck = mt_rand(1, 1000);
        $in = $shift->start() + ($luck <= 90 ? mt_rand(12, 45) : mt_rand(-12, 6));
        $out = $shift->end() + ($luck > 970 ? -mt_rand(15, 50) : mt_rand(0, 9)) + ($extra ? $extra + 5 : 0);

        return match (true) {
            $extra > 0 => [$in, $out],
            $luck > 90 && $luck <= 105 => [], // absent
            $luck > 105 && $luck <= 115 => [$in],
            default => [$in, $out],
        };
    }

    private function adjustments(string $firstMonth): void
    {
        foreach ([
            [0, '113', 'bonus', 12000, 'Sales target'], [1, '114', 'bonus', 8000, 'Sales target'], [1, '110', 'deduction', 2500, 'Lost tool'],
            [2, '113', 'bonus', 15000, 'Sales target'], [2, '107', 'bonus', 5000, 'Employee of the month'], [3, '116', 'deduction', 3000, 'Traffic fine'],
        ] as [$offset, $code, $kind, $amount, $reason]) {
            Adjustment::create(['employee_id' => $this->people[$code]->id, 'month' => Month::add($firstMonth, $offset), 'kind' => $kind, 'amount' => $amount, 'reason' => $reason]);
        }
        // As working time, so it is worth more for somebody who earns more.
        Adjustment::create(['employee_id' => $this->people['115']->id, 'month' => Month::add($firstMonth, 2), 'kind' => 'bonus', 'minutes' => 240, 'reason' => 'Stocktaking on a Friday']);
    }

    private function recruitment(): void
    {
        $interview = fn (int $days, int $hour) => $this->workday($days)->setTime($hour, 0);
        $technician = Vacancy::create(['position_id' => Position::where('title', 'Technician')->value('id'), 'openings' => 1, 'description' => 'Assembly line, morning shift. Two years of experience.']);
        $technician->candidates()->createMany([
            [
                'name' => 'Rami Said', 'phone' => '+963 900 000 301', 'email' => 'rami.said@example.com', 'source' => 'Website', 'stage' => 'applied', 'expected_salary' => 75000,
                'city' => 'Damascus', 'available_from' => $this->now->addDays(20), 'message' => 'I have built kitchens for three years and would like to work in a larger workshop.',
                'education' => [['degree' => 'Diploma in carpentry', 'school' => 'Technical Institute', 'year' => $this->now->year - 4]],
                'experience' => [['title' => 'Carpenter', 'company' => 'Al-Noor Kitchens', 'from' => $this->now->year - 3, 'to' => null]],
            ],
            ['name' => 'Salma Fares', 'phone' => '+963 900 000 302', 'source' => 'Referral', 'stage' => 'interview', 'expected_salary' => 80000, 'interview_at' => $interview(1, 11)],
            ['name' => 'Ghassan Odeh', 'phone' => '+963 900 000 303', 'source' => 'LinkedIn', 'stage' => 'offer', 'expected_salary' => 78000, 'notes' => 'Can start next month.'],
            ['name' => 'Jad Hamdan', 'phone' => '+963 900 000 304', 'source' => 'Website', 'stage' => 'rejected', 'expected_salary' => 120000],
        ]);
        Vacancy::create(['position_id' => Position::where('title', 'Driver')->value('id'), 'openings' => 1])->candidates()->createMany([
            ['name' => 'Wael Zein', 'phone' => '+963 900 000 305', 'source' => 'Referral', 'stage' => 'applied'],
            ['name' => 'Huda Karam', 'phone' => '+963 900 000 306', 'source' => 'Website', 'stage' => 'interview', 'interview_at' => $interview(3, 10)],
        ]);
    }

    /** The first working day at or after today plus so many days. */
    private function workday(int $days): CarbonImmutable
    {
        $day = $this->now->startOfDay()->addDays($days);
        while ($day->dayOfWeek > 4 || in_array($day->format('m-d'), ['01-01', '05-01', '12-25'], true)) {
            $day = $day->addDay();
        }

        return $day;
    }

    /** Runs something as if it were that moment. */
    private function at(string|CarbonImmutable $time, callable $do): mixed
    {
        $before = CarbonImmutable::getTestNow(); // a test may have set the clock itself
        CarbonImmutable::setTestNow($time);

        try {
            return $do();
        } finally {
            CarbonImmutable::setTestNow($before);
        }
    }
}
