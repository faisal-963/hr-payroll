<?php

namespace App\Enums;

/** Who may do everything, and who only sees their own page. Being a manager is not a role: it follows from the structure. */
enum Role: string
{
    case Hr = 'hr';
    case Employee = 'employee';
}
