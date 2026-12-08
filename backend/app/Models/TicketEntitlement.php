<?php

namespace App\Models;

use App\Enums\EntitlementState;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketEntitlement extends Model
{
    protected $fillable = ['ticket_id', 'venue_id', 'state', 'current_room_id', 'rooms_completed', 'entered_at', 'exited_at'];

    protected function casts(): array
    {
        return [
            'state' => EntitlementState::class,
            'rooms_completed' => 'integer',
            'entered_at' => 'datetime',
            'exited_at' => 'datetime',
        ];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class);
    }

    public function currentRoom(): BelongsTo
    {
        return $this->belongsTo(VenueRoom::class, 'current_room_id');
    }
}
