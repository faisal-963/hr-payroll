<?php

namespace App\Enums;

/** Only annual leave uses the yearly balance; only unpaid leave is taken off the salary. */
enum LeaveType: string
{
    case Annual = 'annual';
    case Sick = 'sick';
    case Special = 'special';
    case Unpaid = 'unpaid';
}
