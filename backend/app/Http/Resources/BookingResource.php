<?php

namespace App\Http\Resources;

use App\Models\Booking;
use App\Models\BookingItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Full booking: confirmation page and admin detail.
 * Needs: venues, items.venue, tickets.(entitlements.venue.rooms, roomVisits, booking), payment, deliveries, country, state.
 *
 * @mixin Booking
 */
class BookingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $summary = (new BookingSummaryResource($this->resource))->toArray($request);

        $lines = $this->items
            ->groupBy(fn (BookingItem $i) => $i->venue_id.'|'.$i->category->value.'|'.$i->nationality->value.'|'.$i->unit_price_inr)
            ->map(function ($group) {
                /** @var BookingItem $first */
                $first = $group->first();

                return [
                    'venue' => $first->venue->slug,
                    'venue_name' => $first->venue->name,
                    'category' => $first->category->value,
                    'nationality' => $first->nationality->value,
                    'unit_price_inr' => $first->unit_price_inr,
                    'qty' => $group->count(),
                    'total_inr' => $group->sum('unit_price_inr'),
                    'sort' => $first->venue->sort_order,
                ];
            })
            ->sortBy('sort')->values()
            ->map(fn ($l) => collect($l)->except('sort')->all())->all();

        return array_merge($summary, [
            'contact' => [
                'name' => $this->contact_name,
                'email' => $this->contact_email,
                'mobile' => $this->contact_mobile,
                'city_name' => $this->city_name,
                'state' => $this->state?->name,
                'country' => $this->country->name,
            ],
            'lines' => $lines,
            'garden_total_inr' => $this->garden_total_inr,
            'venues_total_inr' => $this->venues_total_inr,
            'tickets' => TicketResource::collection($this->tickets),
            'payment' => $this->payment ? [
                'reference' => $this->payment->reference,
                'provider' => $this->payment->provider,
                'status' => $this->payment->status,
                'paid_at' => $this->payment->paid_at?->toIso8601String(),
            ] : null,
            'deliveries' => $this->deliveries->map(fn ($d) => [
                'channel' => $d->channel,
                'status' => $d->status,
                'sent_at' => $d->sent_at?->toIso8601String(),
            ])->values(),
        ]);
    }

    /** Relations BookingResource reads. */
    public const RELATIONS = [
        'venues', 'items.venue', 'payment', 'deliveries', 'country', 'state',
        'tickets.entitlements.venue.rooms', 'tickets.roomVisits', 'tickets.booking',
    ];
}
