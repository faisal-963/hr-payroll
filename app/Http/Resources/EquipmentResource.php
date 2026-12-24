<?php

namespace App\Http\Resources;

use App\Models\Equipment;
use App\Models\Handover;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Equipment */
class EquipmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'kind' => $this->kind->value,
            'serial' => $this->serial,
            'notes' => $this->notes,
            'handovers' => $this->handovers->map(fn (Handover $handover) => [
                'id' => $handover->id,
                'employee' => EmployeeResource::ref($handover->employee),
                'employee_left_on' => $handover->employee->left_on?->toDateString(), // then it has to be collected
                'given_on' => $handover->given_on->toDateString(),
                'returned_on' => $handover->returned_on?->toDateString(),
                'note' => $handover->note,
                'return_note' => $handover->return_note,
            ]),
        ];
    }

    /** What one person has right now, for their own page. */
    public static function held(Handover $handover): array
    {
        return [
            'id' => $handover->equipment->id,
            'name' => $handover->equipment->name,
            'kind' => $handover->equipment->kind->value,
            'serial' => $handover->equipment->serial,
            'given_on' => $handover->given_on->toDateString(),
            'note' => $handover->note,
        ];
    }
}
