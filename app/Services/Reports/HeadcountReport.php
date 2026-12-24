<?php

namespace App\Services\Reports;

use App\Http\Resources\EmployeeResource;
use App\Models\Employee;
use App\Support\Month;
use Illuminate\Support\Collection;

/** How many people work here, who joined and who left, over the last twelve months. */
class HeadcountReport
{
    private const MONTHS = 12;

    /** @return array<string, mixed> */
    public function lastYear(): array
    {
        $today = now()->toDateString();
        $months = array_map(fn (int $offset) => Month::add(Month::current(), $offset), range(1 - self::MONTHS, 0));
        $people = Employee::with('position.department')->where('hired_on', '<=', $today)->orderBy('name')->get();

        $byMonth = array_map(fn (string $month) => [
            'month' => $month,
            'joined' => $this->joined($people, $month, $month)->count(),
            'left' => $this->left($people, $month, $month)->count(),
            'people' => $this->at($people, min(Month::days($month)[1], $today))->count(),
        ], $months);

        $joined = $this->joined($people, $months[0], Month::current());
        $left = $this->left($people, $months[0], Month::current());
        $average = array_sum(array_column($byMonth, 'people')) / self::MONTHS;

        return [
            'months' => $byMonth,
            // Turnover: the share of the average team that left within the year.
            'totals' => ['joined' => $joined->count(), 'left' => $left->count(), 'turnover' => $average > 0 ? round($left->count() / $average * 100, 1) : 0],
            'departments' => $people->groupBy('position.department.name')->map(fn (Collection $team, string $name) => [
                'name' => $name,
                'people' => ($now = $this->at($team, $today))->count(),
                'joined' => $team->intersect($joined)->count(),
                'left' => $team->intersect($left)->count(),
                'years' => round($now->avg(fn (Employee $e) => $e->hired_on->diffInYears($today)) ?? 0, 1), // how long they have been here
            ])->sortByDesc('people')->values()->all(),
            'moves' => $joined->map(fn (Employee $e) => $this->move($e, 'joined', $e->hired_on->toDateString()))
                ->concat($left->map(fn (Employee $e) => $this->move($e, 'left', $e->left_on->toDateString())))
                ->sortByDesc('date')->values()->all(),
        ];
    }

    private function joined(Collection $people, string $from, string $to): Collection
    {
        return $people->filter(fn (Employee $e) => $from <= $e->hired_on->format('Y-m') && $e->hired_on->format('Y-m') <= $to);
    }

    private function left(Collection $people, string $from, string $to): Collection
    {
        return $people->filter(fn (Employee $e) => $e->left_on?->isBefore(now()) && $from <= $e->left_on->format('Y-m') && $e->left_on->format('Y-m') <= $to);
    }

    /** The team at the end of a day: whoever has their last day on it is gone by then. */
    private function at(Collection $people, string $day): Collection
    {
        return $people->filter(fn (Employee $e) => $e->employedOn($day) && $e->left_on?->toDateString() !== $day);
    }

    private function move(Employee $employee, string $kind, string $date): array
    {
        return ['kind' => $kind, 'date' => $date, 'employee' => EmployeeResource::ref($employee), 'department' => $employee->position->department->name];
    }
}
