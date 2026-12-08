<?php

namespace App\Models;

use App\Enums\Nationality;
use App\Support\Museum;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

/**
 * A museum visitor, identified by mobile number (passwordless OTP sign-in).
 */
class Visitor extends Authenticatable
{
    use HasApiTokens, HasFactory;

    protected $attributes = ['default_nationality' => 'indian'];

    protected $fillable = ['mobile', 'name', 'email', 'country_id', 'state_id', 'city_name', 'default_nationality', 'last_login_at'];

    protected function casts(): array
    {
        return [
            'default_nationality' => Nationality::class,
            'last_login_at' => 'datetime',
        ];
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function state(): BelongsTo
    {
        return $this->belongsTo(State::class);
    }

    public function getFirstNameAttribute(): ?string
    {
        return $this->name ? explode(' ', trim($this->name))[0] : null;
    }

    public function getInitialsAttribute(): string
    {
        return Museum::initials($this->name);
    }
}
