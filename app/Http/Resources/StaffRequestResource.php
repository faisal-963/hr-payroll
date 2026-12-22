<?php

namespace App\Http\Resources;

use App\Models\AdvanceInstalment;
use App\Models\StaffRequest;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin StaffRequest */
class StaffRequestResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $pending = $this->status->value === 'pending';

        return [
            'id' => $this->id,
            'kind' => $this->kind->value,
            'status' => $this->status->value,
            'employee' => EmployeeResource::ref($this->employee),
            'leave_type' => $this->leave_type?->value,
            'starts_on' => $this->starts_on->toDateString(),
            'ends_on' => $this->ends_on->toDateString(),
            'days' => $this->days,
            'from_time' => $this->from_time,
            'to_time' => $this->to_time,
            'is_paid' => $this->is_paid,
            'minutes' => $this->minutes,
            'amount' => $this->amount === null ? null : Money::format($this->amount),
            'instalments' => $this->instalments,
            'schedule' => $this->whenLoaded('schedule', fn () => $this->schedule->map(fn (AdvanceInstalment $part) => [
                'month' => $part->month, 'amount' => Money::format($part->amount), 'paid' => $part->payslip_id !== null,
            ])),
            'reason' => $this->reason,
            'decided_by' => $this->decider?->name,
            'decided_at' => $this->decided_at?->toIso8601String(),
            'decision_note' => $this->decision_note,
            'created_at' => $this->created_at->toIso8601String(),
            'can' => [
                'decide' => $pending && $request->user()->can('decide', $this->resource),
                'cancel' => in_array($this->status->value, ['pending', 'approved'], true) && $request->user()->can('cancel', $this->resource),
            ],
        ];
    }
}
