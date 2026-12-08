<?php

namespace App\Enums;

enum ScanResult: string
{
    case Allowed = 'allowed';
    case Denied = 'denied';
}
