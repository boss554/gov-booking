<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Support\Museum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Booking extends Model
{
    protected $fillable = [
        'reference', 'visitor_id', 'visit_date', 'status', 'contact_name', 'contact_email', 'contact_mobile',
        'country_id', 'state_id', 'city_name', 'garden_total_inr', 'venues_total_inr', 'total_inr', 'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => BookingStatus::class,
            'visit_date' => 'date:Y-m-d',
            'cancelled_at' => 'datetime',
            'garden_total_inr' => 'integer',
            'venues_total_inr' => 'integer',
            'total_inr' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'reference';
    }

    public function visitor(): BelongsTo
    {
        return $this->belongsTo(Visitor::class);
    }

    public function venues(): BelongsToMany
    {
        return $this->belongsToMany(Venue::class, 'booking_venues')->orderBy('sort_order');
    }

    public function items(): HasMany
    {
        return $this->hasMany(BookingItem::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class)->orderBy('position');
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(Delivery::class);
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function state(): BelongsTo
    {
        return $this->belongsTo(State::class);
    }

    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->where('status', BookingStatus::Confirmed)
            ->whereDate('visit_date', '>=', Museum::today()->toDateString());
    }

    public function scopeHistory(Builder $query): Builder
    {
        return $query->where(fn (Builder $q) => $q
            ->where('status', '!=', BookingStatus::Confirmed)
            ->orWhereDate('visit_date', '<', Museum::today()->toDateString()));
    }

    /** Search by reference, contact name, e-mail, visitor mobile or ticket code. */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        $like = '%'.addcslashes(trim($term), '%_\\').'%';
        $code = Museum::normaliseCode($term);

        return $query->where(fn (Builder $q) => $q
            ->where('reference', 'like', $like)
            ->orWhere('contact_name', 'like', $like)
            ->orWhere('contact_email', 'like', $like)
            ->orWhereHas('visitor', fn (Builder $v) => $v->where('mobile', 'like', $like))
            ->when($code !== '', fn (Builder $q2) => $q2->orWhereHas('tickets', fn (Builder $t) => $t->where('code', 'like', '%'.$code.'%'))));
    }

    public function isCancellable(): bool
    {
        if ($this->status !== BookingStatus::Confirmed) {
            return false;
        }

        if ($this->visit_date->toDateString() < Museum::today()->toDateString()) {
            return false;
        }

        return ! ScanEvent::query()->whereIn('ticket_id', $this->tickets()->select('id'))->exists();
    }
}
