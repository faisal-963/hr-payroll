<?php

namespace App\Enums;

/** What one calendar day was for one person. Incomplete: one fingerprint only, so somebody has to add the other. */
enum DayStatus: string
{
    case Present = 'present';
    case Absent = 'absent';
    case Incomplete = 'incomplete';
    case Leave = 'leave';
    case Holiday = 'holiday';
    case Rest = 'rest';
    case Working = 'working';
    case Upcoming = 'upcoming';
    case NotEmployed = 'not_employed';
}
