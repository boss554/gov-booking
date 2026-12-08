<?php

namespace App\Enums;

enum Category: string
{
    case Adult = 'adult';
    case Child = 'child';
    case Senior = 'senior';

    public function ageRange(): string
    {
        return match ($this) {
            self::Adult => '18 – 59 years',
            self::Child => '3 – 17 years',
            self::Senior => '60 years and above',
        };
    }
}
