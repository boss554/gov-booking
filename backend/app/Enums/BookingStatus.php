<?php

namespace App\Enums;

enum BookingStatus: string
{
    case Confirmed = 'confirmed';
    case Completed = 'completed';
    case Expired = 'expired';
    case Cancelled = 'cancelled';
}
