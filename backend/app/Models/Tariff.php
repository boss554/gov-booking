<?php

namespace App\Models;

use App\Enums\Category;
use App\Enums\Nationality;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Tariff extends Model
{
    protected $fillable = ['venue_id', 'category', 'nationality', 'price_inr', 'updated_by'];

    protected function casts(): array
    {
        return [
            'category' => Category::class,
            'nationality' => Nationality::class,
            'price_inr' => 'integer',
        ];
    }

    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class);
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by')->withTrashed();
    }
}
