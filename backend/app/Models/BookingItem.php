<?php

namespace App\Models;

use App\Enums\Category;
use App\Enums\Nationality;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A price snapshot: one venue for one ticket, at the price charged. */
class BookingItem extends Model
{
    protected $fillable = ['booking_id', 'ticket_id', 'venue_id', 'category', 'nationality', 'unit_price_inr'];

    protected function casts(): array
    {
        return [
            'category' => Category::class,
            'nationality' => Nationality::class,
            'unit_price_inr' => 'integer',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class);
    }
}
