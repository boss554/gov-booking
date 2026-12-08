<?php

namespace App\Http\Resources;

use App\Enums\EntryRule;
use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Admin tickets table. Needs: entitlements.venue.rooms.
 *
 * @mixin Ticket
 */
class TicketSummaryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $scannable = $this->entitlements->filter(fn ($e) => $e->venue->entry_rule !== EntryRule::AlwaysOpen)
            ->sortBy(fn ($e) => $e->venue->sort_order);
        $library = $scannable->first(fn ($e) => $e->venue->entry_rule === EntryRule::Rooms);

        return [
            'code' => $this->code,
            'code_display' => $this->code_display,
            'short_ref' => $this->short_ref,
            'holder_name' => $this->holder_name,
            'category' => $this->category->value,
            'nationality' => $this->nationality->value,
            'visit_date' => $this->visit_date->toDateString(),
            'venues' => $scannable->map(fn ($e) => $e->venue->slug)->values(),
            'library' => $library ? ['visited' => $library->rooms_completed, 'total' => $library->venue->rooms->count()] : null,
            'status' => $this->status->value,
        ];
    }
}
