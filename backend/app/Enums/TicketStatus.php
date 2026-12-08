<?php

namespace App\Enums;

enum TicketStatus: string
{
    case Active = 'active';
    case PartlyUsed = 'partly_used';
    case FullyUsed = 'fully_used';
    case Cancelled = 'cancelled';
    case Expired = 'expired';
}
