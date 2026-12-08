<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * Small helpers for "museum local time". Timestamps are stored in UTC;
 * visit dates and "today" are always in the museum's timezone.
 */
final class Museum
{
    public static function timezone(): string
    {
        return config('museum.timezone');
    }

    public static function now(): Carbon
    {
        return Carbon::now(self::timezone());
    }

    public static function today(): Carbon
    {
        return Carbon::today(self::timezone());
    }

    /** "MHM7LAFBN4BGP4" -> "MHM 7LAF BN4B GP4" */
    public static function formatCode(string $code): string
    {
        return substr($code, 0, 3).' '.trim(chunk_split(substr($code, 3), 4, ' '));
    }

    /** Scanner input -> stored code (spaces removed, upper-case). */
    public static function normaliseCode(string $input): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $input) ?? '');
    }

    public static function initials(?string $name): string
    {
        $parts = preg_split('/\s+/', trim((string) $name)) ?: [];
        $letters = array_map(fn ($p) => mb_substr($p, 0, 1), array_slice(array_filter($parts), 0, 2));

        return mb_strtoupper(implode('', $letters)) ?: 'V';
    }
}
