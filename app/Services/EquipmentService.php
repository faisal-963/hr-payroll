<?php

namespace App\Services;

use App\Exceptions\ConflictException;
use App\Models\Employee;
use App\Models\Equipment;
use App\Models\Handover;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Hands equipment out and takes it back. A thing can only be with one person at a time. */
class EquipmentService
{
    public function handOver(Equipment $equipment, Employee $employee, string $day, ?string $note): Handover
    {
        return DB::transaction(function () use ($equipment, $employee, $day, $note) {
            Equipment::whereKey($equipment->id)->lockForUpdate()->first(); // two people cannot hand it out at once

            if ($holder = $equipment->current()->first()) {
                throw new ConflictException(__('messages.equipment.taken', ['name' => $holder->employee->name]));
            }
            if (! $employee->employedOn($day)) {
                throw ValidationException::withMessages(['given_on' => [__('messages.equipment.not_employed', ['name' => $employee->name])]]);
            }
            $lastReturn = $equipment->handovers()->max('returned_on');
            if ($lastReturn !== null && $day < $lastReturn) {
                throw ValidationException::withMessages(['given_on' => [__('messages.equipment.before_return', ['date' => $lastReturn])]]);
            }

            return $equipment->handovers()->create(['employee_id' => $employee->id, 'given_on' => $day, 'note' => $note]);
        });
    }

    public function takeBack(Equipment $equipment, string $day, ?string $note): void
    {
        $handover = $equipment->current()->first() ?? throw new ConflictException(__('messages.equipment.in_store'));
        if ($day < $handover->given_on->toDateString()) {
            throw ValidationException::withMessages(['returned_on' => [__('messages.equipment.before_given', ['date' => $handover->given_on->toDateString()])]]);
        }

        $handover->update(['returned_on' => $day, 'return_note' => $note]);
    }

    /** Only while it is in the store: otherwise nobody would remember to ask for it back. */
    public function delete(Equipment $equipment): void
    {
        if ($holder = $equipment->current()->first()) {
            throw new ConflictException(__('messages.equipment.taken', ['name' => $holder->employee->name]));
        }

        $equipment->delete();
    }
}
