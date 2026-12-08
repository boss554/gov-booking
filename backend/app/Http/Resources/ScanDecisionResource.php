<?php

namespace App\Http\Resources;

use App\Enums\EntryRule;
use App\Services\ScanDecision;
use App\Support\Museum;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property ScanDecision $resource */
class ScanDecisionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $d = $this->resource;
        $ticket = $d->ticket?->load(['entitlements.venue.rooms', 'roomVisits']);
        $entitlements = $ticket ? TicketResource::entitlements($ticket) : [];
        $current = collect($entitlements)->firstWhere('venue.slug', $d->venueSlug);

        return [
            'result' => $d->result->value,
            'direction' => $d->direction->value,
            'reason' => $d->reason?->value,
            'title' => $d->title,
            'message' => $d->message,
            'hint' => $d->hint,
            'scanned_at' => $d->scannedAt->format(DATE_ATOM),
            'code_display' => Museum::formatCode($d->code),
            'venue' => $d->venueSlug,
            'ticket' => $ticket ? [
                'holder_name' => $ticket->holder_name,
                'category' => $ticket->category->value,
                'nationality' => $ticket->nationality->value,
                'short_ref' => $ticket->short_ref,
                'this_venue' => $current,
                'access' => collect($entitlements)
                    ->filter(fn ($e) => $e['entry_rule'] !== EntryRule::AlwaysOpen->value)
                    ->map(fn ($e) => [
                        'venue' => $e['venue']['slug'],
                        'name' => $e['venue']['name'],
                        'state' => $e['state'],
                        'rooms_completed' => $e['rooms_completed'] ?? null,
                        'rooms_total' => $e['rooms_total'] ?? null,
                    ])->values(),
            ] : null,
        ];
    }
}
