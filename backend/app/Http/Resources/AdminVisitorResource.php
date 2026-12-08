<?php

namespace App\Http\Resources;

use App\Models\Visitor;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Visitor */
class AdminVisitorResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $from = collect([$this->city_name, $this->state?->name, $this->country?->name])->filter()->implode(', ');

        return [
            'id' => $this->id,
            'name' => $this->name ?? 'Visitor',
            'initials' => $this->initials,
            'email' => $this->email,
            'mobile' => $this->mobile,
            'from' => $from ?: null,
            'rate' => $this->country && ! $this->country->isIndia() ? 'foreign' : 'indian',
            'bookings_count' => (int) $this->bookings_count,
            'lifetime_value_inr' => (int) $this->lifetime_value_inr,
            'joined_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
