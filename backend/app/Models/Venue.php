<?php

namespace App\Models;

use App\Enums\EntryRule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * garden (always included), library (6 rooms), submarine and lightshow (single entry).
 */
class Venue extends Model
{
    protected $fillable = ['slug', 'name', 'short_name', 'subtitle', 'description', 'icon', 'theme', 'duration_minutes', 'entry_rule', 'is_included', 'is_bookable', 'daily_capacity', 'sort_order'];

    protected function casts(): array
    {
        return [
            'entry_rule' => EntryRule::class,
            'is_included' => 'boolean',
            'is_bookable' => 'boolean',
            'daily_capacity' => 'integer',
            'duration_minutes' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(VenueRoom::class)->orderBy('number');
    }

    public function highlights(): HasMany
    {
        return $this->hasMany(VenueHighlight::class)->orderBy('sort_order');
    }

    public function tariffs(): HasMany
    {
        return $this->hasMany(Tariff::class);
    }

    /** Venues a visitor can choose (everything except the always-included garden). */
    public function scopeSelectable(Builder $query): Builder
    {
        return $query->where('is_included', false);
    }

    /** Icons and colour themes the admin can pick for a venue (rendered by the frontend). */
    public const ICONS = ['map-pin', 'book-open', 'anchor', 'sparkles', 'landmark', 'ship', 'compass', 'palette', 'camera', 'music', 'trees', 'ticket'];

    public const THEMES = ['slate', 'gold', 'teal', 'violet', 'rose', 'blue', 'green'];

    public function bookingVenues(): BelongsToMany
    {
        return $this->belongsToMany(Booking::class, 'booking_venues');
    }

    public function hasRooms(): bool
    {
        return $this->entry_rule === EntryRule::Rooms;
    }
}
