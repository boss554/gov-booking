<?php

namespace App\Enums;

enum EntitlementState: string
{
    case Pending = 'pending';
    case Inside = 'inside';
    case Completed = 'completed';
}
