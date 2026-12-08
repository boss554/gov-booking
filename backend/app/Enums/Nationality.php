<?php

namespace App\Enums;

enum Nationality: string
{
    case Indian = 'indian';
    case Foreign = 'foreign';

    public function label(): string
    {
        return $this === self::Indian ? 'Indian' : 'Non-Indian';
    }
}
