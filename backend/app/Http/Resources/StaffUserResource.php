<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Needs: venues, gate.
 *
 * @mixin User
 */
class StaffUserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'initials' => $this->initials,
            'role' => $this->role->value,
            'is_active' => $this->is_active,
            'venues' => $this->whenLoaded('venues', fn () => $this->venues->pluck('slug')->values()),
            'gate_id' => $this->gate_id,
            'gate' => $this->whenLoaded('gate', fn () => $this->gate ? ['code' => $this->gate->code, 'name' => $this->gate->name] : null),
            'last_login_at' => $this->last_login_at?->toIso8601String(),
            'is_self' => $request->user()?->is($this->resource) ?? false,
        ];
    }
}
