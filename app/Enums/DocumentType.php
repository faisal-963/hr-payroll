<?php

namespace App\Enums;

enum DocumentType: string
{
    case Contract = 'contract';
    case Identity = 'identity';
    case Passport = 'passport';
    case Residency = 'residency';
    case HealthCard = 'health_card';
    case License = 'license';
    case Other = 'other';
}
