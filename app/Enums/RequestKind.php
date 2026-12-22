<?php

namespace App\Enums;

enum RequestKind: string
{
    case Leave = 'leave';
    case Permission = 'permission';
    case Overtime = 'overtime';
    case Advance = 'advance';
    case Punch = 'punch';
}
