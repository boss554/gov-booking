<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VenueRoom extends Model
{
    protected $fillable = ['venue_id', 'number', 'name'];

    protected function casts(): array
    {
        return ['number' => 'integer'];
    }

    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class);
    }
}
