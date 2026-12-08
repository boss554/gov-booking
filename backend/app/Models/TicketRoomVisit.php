<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketRoomVisit extends Model
{
    public $timestamps = false;

    protected $fillable = ['ticket_id', 'venue_room_id', 'entered_at', 'exited_at'];

    protected function casts(): array
    {
        return [
            'entered_at' => 'datetime',
            'exited_at' => 'datetime',
        ];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(VenueRoom::class, 'venue_room_id');
    }
}
