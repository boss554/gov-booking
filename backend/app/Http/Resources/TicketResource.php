<?php

namespace App\Http\Resources;

use App\Enums\EntitlementState;
use App\Enums\EntryRule;
use App\Models\Ticket;
use App\Models\TicketEntitlement;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Needs: entitlements.venue.rooms, roomVisits, booking (for booking_reference).
 *
 * @mixin Ticket
 */
class TicketResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'code' => $this->code,
            'code_display' => $this->code_display,
            'short_ref' => $this->short_ref,
            'booking_reference' => $this->whenLoaded('booking', fn () => $this->booking->reference),
            'holder_name' => $this->holder_name,
            'category' => $this->category->value,
            'nationality' => $this->nationality->value,
            'visit_date' => $this->visit_date->toDateString(),
            'status' => $this->status->value,
            'entitlements' => $this->whenLoaded('entitlements', fn () => self::entitlements($this->resource)),
        ];
    }

    /** Shared by the ticket card and the scanner result. */
    public static function entitlements(Ticket $ticket): array
    {
        $visits = $ticket->relationLoaded('roomVisits') ? $ticket->roomVisits : $ticket->roomVisits()->get();

        return $ticket->entitlements
            ->sortBy(fn (TicketEntitlement $e) => $e->venue->sort_order)
            ->map(function (TicketEntitlement $e) use ($visits) {
                $venue = $e->venue;
                $row = [
                    'venue' => ['slug' => $venue->slug, 'name' => $venue->name],
                    'entry_rule' => $venue->entry_rule->value,
                    'state' => $e->state->value,
                    'entered_at' => $e->entered_at?->toIso8601String(),
                    'exited_at' => $e->exited_at?->toIso8601String(),
                ];

                if ($venue->entry_rule === EntryRule::Rooms) {
                    $rooms = $venue->relationLoaded('rooms') ? $venue->rooms : $venue->rooms()->get();
                    $row['rooms_completed'] = $e->rooms_completed;
                    $row['rooms_total'] = $rooms->count();
                    $row['rooms'] = $rooms->map(function ($room) use ($visits, $e) {
                        $visit = $visits->firstWhere('venue_room_id', $room->id);

                        return [
                            'number' => $room->number,
                            'state' => match (true) {
                                $visit?->exited_at !== null => 'done',
                                $visit !== null && $e->state === EntitlementState::Inside => 'inside',
                                default => 'open',
                            },
                        ];
                    })->values()->all();
                }

                return $row;
            })->values()->all();
    }
}
