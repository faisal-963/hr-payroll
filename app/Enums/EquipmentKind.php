<?php

namespace App\Enums;

enum EquipmentKind: string
{
    case Computer = 'computer';
    case Phone = 'phone';
    case Vehicle = 'vehicle';
    case Tool = 'tool';
    case Key = 'key';
    case Other = 'other';
}
