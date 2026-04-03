<?php

namespace App\Enums;

enum ProjectStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
    case Completed = 'completed';
    case OnHold = 'on_hold';
}
