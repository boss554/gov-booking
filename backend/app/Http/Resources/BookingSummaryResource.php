<?php

namespace App\Http\Resources;

use App\Models\Booking;
use App\Models\Visitor;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Needs: venues, tickets. Admin lists also load visitor.
 *
 * @mixin Booking
 */
class BookingSummaryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'reference' => $this->reference,
            'visit_date' => $this->visit_date->toDateString(),
            'status' => $this->status->value,
            'venues' => $this->whenLoaded('venues', fn () => $this->venues->map(fn ($v) => ['slug' => $v->slug, 'name' => $v->name])->values()),
            'guests' => $this->whenLoaded('tickets', fn () => $this->tickets->count()),
            'holders' => $this->whenLoaded('tickets', fn () => $this->tickets->map(fn ($t) => [
                'name' => $t->holder_name,
                'code_suffix' => substr($t->code, -4),
            ])->values()),
            'total_inr' => $this->total_inr,
            'created_at' => $this->created_at?->toIso8601String(),
            'can_cancel' => $this->when($request->user() instanceof Visitor, fn () => $this->isCancellable()),
            'visitor' => $this->whenLoaded('visitor', fn () => [
                'name' => $this->contact_name,
                'email' => $this->contact_email,
                'mobile' => $this->visitor->mobile,
            ]),
        ];
    }
}
