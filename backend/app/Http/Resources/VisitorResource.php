<?php

namespace App\Http\Resources;

use App\Models\Visitor;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Visitor */
class VisitorResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'mobile' => $this->mobile,
            'name' => $this->name,
            'first_name' => $this->first_name,
            'initials' => $this->initials,
            'email' => $this->email,
            'country' => $this->whenLoaded('country', fn () => $this->country ? [
                'id' => $this->country->id, 'name' => $this->country->name, 'iso2' => $this->country->iso2, 'dial_code' => $this->country->dial_code,
            ] : null),
            'state' => $this->whenLoaded('state', fn () => $this->state ? ['id' => $this->state->id, 'name' => $this->state->name] : null),
            'city_name' => $this->city_name,
            'default_nationality' => $this->default_nationality->value,
        ];
    }
}
