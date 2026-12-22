<?php

namespace App\Policies;

use App\Enums\RequestKind;
use App\Enums\RequestStatus;
use App\Models\StaffRequest;
use App\Models\User;

class StaffRequestPolicy
{
    /** A manager decides for everybody below them, HR for everybody. Money is HR's decision, and nobody decides on their own request. */
    public function decide(User $user, StaffRequest $request): bool
    {
        if ($user->loadMissing('employee')->employee?->id === $request->employee_id) {
            return false;
        }

        return $user->isHr() || ($request->kind !== RequestKind::Advance && in_array($request->employee_id, $user->employeeIdsBelow(), true));
    }

    public function cancel(User $user, StaffRequest $request): bool
    {
        return $user->isHr() || ($request->status === RequestStatus::Pending && $user->loadMissing('employee')->employee?->id === $request->employee_id);
    }
}
