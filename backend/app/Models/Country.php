<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Country extends Model
{
    public $timestamps = false;

    protected $fillable = ['id', 'name', 'iso2', 'dial_code'];

    public function states(): HasMany
    {
        return $this->hasMany(State::class)->orderBy('name');
    }

    public function isIndia(): bool
    {
        return $this->iso2 === 'IN';
    }
}
