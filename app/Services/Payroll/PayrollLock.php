<?php

namespace App\Services\Payroll;

use App\Exceptions\ConflictException;
use App\Models\Payroll;

/** Once a month is paid, whatever its payslips were calculated from must stay as it was. */
class PayrollLock
{
    /** @param string $from A day ("2026-12-22") or a month: the earliest one that would change. */
    public function ensureOpen(string $from): void
    {
        $month = substr($from, 0, 7);

        if ($this->isClosed($month)) {
            throw new ConflictException(__('messages.payroll.closed', ['month' => $month]));
        }
    }

    public function isClosed(string $month): bool
    {
        return $month <= (string) Payroll::lastClosed();
    }
}
