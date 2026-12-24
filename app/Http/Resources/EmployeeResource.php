<?php

namespace App\Http\Resources;

use App\Models\Document;
use App\Models\Employee;
use App\Models\Salary;
use App\Support\Money;
use App\Support\Month;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Employee */
class EmployeeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $user = $request->user();
        // A manager sees who is in the team and when they work, but not what they earn or their papers.
        $private = $user->isHr() || $this->user_id === $user->id;

        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'position' => ['id' => $this->position->id, 'title' => $this->position->title],
            'department' => ['id' => $this->position->department->id, 'name' => $this->position->department->name],
            'manager' => self::ref($this->manager),
            'shift' => ['id' => $this->shift->id, 'name' => $this->shift->name],
            'work_mode' => $this->work_mode->value,
            'hired_on' => $this->hired_on->toDateString(),
            'left_on' => $this->left_on?->toDateString(),
            'is_current' => $this->employedOn(now()->toDateString()),
            'annual_leave_days' => $this->annual_leave_days,
            $this->mergeWhen($user->isHr(), fn () => [
                'notes' => $this->notes,
                'account' => $this->whenLoaded('user', fn () => $this->user?->only(['email', 'role', 'is_active'])),
            ]),
            $this->mergeWhen($private, fn () => [
                'bank_name' => $this->bank_name,
                'bank_account' => $this->bank_account,
                'salary' => $this->whenLoaded('salaries', fn () => self::salary($this->salaryIn(Month::current()))),
                'salaries' => $this->whenLoaded('salaries', fn () => $this->salaries->reverse()->values()->map(self::salary(...))),
                'documents' => $this->whenLoaded('documents', fn () => $this->documents->sortBy('expires_on')->values()->map(self::document(...))),
                'equipment' => $this->whenLoaded('held', fn () => $this->held->map(EquipmentResource::held(...))),
            ]),
        ];
    }

    /** The short form used wherever a person is only mentioned. */
    public static function ref(?Employee $employee): ?array
    {
        return $employee ? ['id' => $employee->id, 'name' => $employee->name] : null;
    }

    public static function salary(?Salary $salary): ?array
    {
        return $salary ? [
            'id' => $salary->id,
            'from_month' => $salary->from_month,
            'basic' => Money::format($salary->basic),
            'allowances' => Money::format($salary->allowances),
        ] : null;
    }

    public static function document(Document $document): array
    {
        return [
            'id' => $document->id,
            'type' => ['id' => $document->type->id, 'name' => $document->type->name],
            'number' => $document->number,
            'expires_on' => $document->expires_on?->toDateString(),
            'file_name' => $document->file_name,
            'days_left' => $document->expires_on ? (int) today()->diffInDays($document->expires_on) : null,
        ];
    }
}
