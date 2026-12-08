<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Key/value museum settings, cached as one array.
 */
class Setting extends Model
{
    public const DEFAULTS = [
        'museum_name' => 'Maritime Heritage Museum',
        'support_email' => 'help@museum.local',
        'support_phone' => '+91 22 4000 1234',
        'address' => 'Harbour Front, Colaba, Mumbai 400005',
        'directions' => 'Nearest station: Churchgate (2.4 km). Paid parking is available at the Anchor Plaza gate. The whole campus is step-free except Chamber V, which has a lift on request.',
        'opens_at' => '09:30',
        'closes_at' => '18:00',
        'closing_weekday' => 1, // ISO: 1 = Monday
        'advance_days' => 60,
        'max_visitors' => 10,
        'same_day_cutoff' => '16:00',
    ];

    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    const CREATED_AT = null;

    protected $fillable = ['key', 'value'];

    protected function casts(): array
    {
        return ['value' => 'json'];
    }

    /** @return array<string, mixed> */
    public static function allValues(): array
    {
        return Cache::rememberForever('settings', function () {
            return array_merge(self::DEFAULTS, static::query()->pluck('value', 'key')->all());
        });
    }

    public static function get(string $key): mixed
    {
        return self::allValues()[$key] ?? null;
    }

    /** @param array<string, mixed> $values */
    public static function put(array $values): void
    {
        foreach ($values as $key => $value) {
            static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }

        Cache::forget('settings');
    }
}
