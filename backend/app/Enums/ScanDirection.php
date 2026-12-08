<?php

namespace App\Enums;

enum ScanDirection: string
{
    case Auto = 'auto';
    case Entry = 'entry';
    case Exit = 'exit';
}
