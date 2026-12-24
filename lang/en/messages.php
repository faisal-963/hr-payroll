<?php

// Everything the API itself says, apart from validation rules (validation.php).
// lang/ar/messages.php has exactly the same keys; tests/Feature/LocalizationTest.php checks that.

return [
    'auth' => [
        'failed' => 'The provided credentials are incorrect.',
        'deactivated' => 'This account has been deactivated.',
        'logged_out' => 'Logged out.',
    ],

    'too_long' => 'The range must be shorter than :days days.',

    'employees' => [
        'ring' => 'The manager cannot be this person or somebody below them.',
        'only_salary' => 'An employee needs at least one salary. Change this one instead.',
        'has_records' => ':name already has records and cannot be deleted. Enter their last working day instead.',
    ],

    'structure' => [
        'ring' => 'A department cannot be placed inside itself.',
        'department_used' => ':name still has positions or departments inside it.',
        'position_used' => ':name still has employees or vacancies.',
    ],

    'shifts' => [
        'long_break' => 'The break is longer than the shift.',
        'used' => ':name is still somebody’s shift.',
    ],

    'holidays' => [
        'taken' => ':date is already a holiday: :name.',
    ],

    'policies' => [
        'title' => 'title',
    ],

    'equipment' => [
        'taken' => 'This is with :name at the moment. Take it back first.',
        'in_store' => 'Nobody has this at the moment.',
        'not_employed' => ':name did not work here on that day.',
        'before_return' => 'It was only brought back on :date.',
        'before_given' => 'It was only handed over on :date.',
    ],

    'documents' => [
        'type_used' => 'There are documents of the type :name. Delete them first.',
    ],

    'imports' => [
        'empty' => 'The file is empty.',
        'format' => 'This file cannot be read. Export it from the device as text, CSV or Excel (.xlsx).',
        'size' => 'This file is too large.',
        'nothing_new' => 'There are no new fingerprints in this file.',
    ],

    'requests' => [
        'no_employee' => 'Choose the employee this request is for.',
        'not_employed' => 'The employee does not work here on these days.',
        'whole_shift' => 'A permission must be shorter than the shift. Request leave instead.',
        'no_working_days' => 'There is no working day in this range.',
        'overlap' => 'There is already a leave on some of these days.',
        'two_years' => 'Annual leave cannot run into the next year. Send one request for each year.',
        'balance' => 'Not enough annual leave. Requested days: :days. Days left: :left.',
        'advance_limit' => 'The most that can be advanced now is :amount.',
        'advance_started' => 'Part of this advance has already been held back from a salary.',
        'future_punch' => 'This time has not come yet.',
        'known_punch' => 'This fingerprint is already there.',
        'decided' => 'Somebody has already decided on this request.',
    ],

    'payroll' => [
        'closed' => 'Payroll is closed up to this month (:month), so this can no longer change.',
        'not_next' => 'Months are closed in order. The next one is :month.',
        'not_over' => 'The month :month is not over yet.',
        'negative' => 'The deductions of :name are higher than the salary. Correct them before closing.',
        'paid' => 'This month is marked as paid. Take that back before reopening it.',
        'only_last' => 'Only the last closed month can be reopened.',
        'first_month' => 'The first month cannot change after a payroll has been closed.',
    ],

    'recruitment' => [
        'already_hired' => ':name has already been hired.',
        'website' => 'Website',
        'has_candidates' => 'This vacancy has candidates and cannot be deleted. Close it instead.',
    ],

    'certificate' => [
        'title' => 'Salary certificate',
        'to_whom' => 'To whom it may concern',
        'intro' => 'We confirm that the following details about our employee are correct:',
        'since' => 'Works here since',
        'until' => 'Last working day',
        'monthly' => 'Monthly salary',
        'purpose' => 'This certificate was issued at the request of the employee, without any liability on our part.',
        'signature' => 'Signature and stamp',
    ],

    'pdf' => [
        'payslip' => 'Payslip',
        'month' => 'Month',
        'employee' => 'Employee',
        'code' => 'Number',
        'name' => 'Name',
        'department' => 'Department',
        'position' => 'Position',
        'earnings' => 'Earnings',
        'deductions' => 'Deductions',
        'bank_name' => 'Bank',
        'bank_account' => 'Account number',
        'gross' => 'Gross',
        'net' => 'Net pay',
        'attendance' => 'Attendance',
        'present' => 'Days worked',
        'leave' => 'Paid leave',
        'absent' => 'Absent',
        'late' => 'Late',
        'hours' => 'h',
        'minutes' => 'min',
        'days' => ':count day|:count days',
        'total' => 'Total',
        'page' => 'Page',
        'nothing' => 'None',
        'lines' => [
            'basic' => 'Basic salary',
            'allowances' => 'Allowances',
            'overtime' => 'Overtime',
            'rest_overtime' => 'Work on days off',
            'bonus' => 'Bonus',
            'absence' => 'Absence',
            'unpaid_leave' => 'Unpaid leave',
            'lateness' => 'Lateness and leaving early',
            'unpaid_permission' => 'Unpaid permission',
            'deduction' => 'Deduction',
            'insurance' => 'Insurance',
            'advance' => 'Advance instalment',
        ],
    ],
];
