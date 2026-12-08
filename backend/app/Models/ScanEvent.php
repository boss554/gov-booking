<?php

namespace App\Models;

use App\Enums\DenyReason;
use App\Enums\ScanDirection;
use App\Enums\ScanResult;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Append-only audit log of every gate decision. */
class ScanEvent extends Model
{
    const UPDATED_AT = null;

    protected $fillable = ['ticket_id', 'raw_code', 'venue_id', 'venue_room_id', 'direction', 'result', 'reason', 'message', 'user_id', 'gate_id', 'created_at'];

    protected function casts(): array
    {
        return [
            'direction' => ScanDirection::class,
            'result' => ScanResult::class,
            'reason' => DenyReason::class,
            'created_at' => 'datetime',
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

    public function room(): BelongsTo
    {
        return $this->belongsTo(VenueRoom::class, 'venue_room_id');
    }

    public function scannedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }

    public function gate(): BelongsTo
    {
        return $this->belongsTo(Gate::class);
    }
}
