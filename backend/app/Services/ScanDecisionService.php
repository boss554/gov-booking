<?php

namespace App\Services;

use App\Enums\DenyReason;
use App\Enums\EntitlementState;
use App\Enums\ScanDirection;
use App\Enums\ScanResult;
use App\Enums\TicketStatus;
use App\Models\ScanEvent;
use App\Models\Ticket;
use App\Models\TicketEntitlement;
use App\Models\User;
use App\Models\Venue;
use App\Models\VenueRoom;
use App\Support\Museum;
use Illuminate\Support\Facades\DB;

/**
 * The gate state machine. Every scan, allowed or denied, is written to scan_events
 * in the same transaction as the state change.
 */
class ScanDecisionService
{
    public function decide(User $staff, string $rawCode, Venue $venue, ?int $roomNumber, ScanDirection $direction): ScanDecision
    {
        return DB::transaction(function () use ($staff, $rawCode, $venue, $roomNumber, $direction) {
            $code = Museum::normaliseCode($rawCode);
            $room = $roomNumber !== null ? $venue->rooms()->where('number', $roomNumber)->first() : null;
            $now = now();

            $ticket = Ticket::query()->where('code', $code)->lockForUpdate()->first();

            [$result, $resolved, $reason, $message, $hint] = $ticket
                ? $this->evaluate($ticket, $venue, $room, $direction, $now)
                : [ScanResult::Denied, $this->fallbackDirection($direction), DenyReason::NotFound,
                    'Barcode not recognised. This ticket was not issued by the museum.', 'This ticket was not issued by the museum.'];

            ScanEvent::create([
                'ticket_id' => $ticket?->id,
                'raw_code' => mb_substr($rawCode, 0, 40),
                'venue_id' => $venue->id,
                'venue_room_id' => $room?->id,
                'direction' => $resolved,
                'result' => $result,
                'reason' => $reason,
                'message' => $message,
                'user_id' => $staff->id,
                'gate_id' => $staff->gate_id,
                'created_at' => $now,
            ]);

            if ($ticket && $result === ScanResult::Allowed) {
                $ticket->refreshStatus();
            }

            $title = $result === ScanResult::Allowed ? $ticket->holder_name : $reason->title();

            return new ScanDecision($result, $resolved, $reason, $title, $message, $hint, $code, $ticket?->fresh(), $venue->slug, $now);
        });
    }

    /** @return array{0: ScanResult, 1: ScanDirection, 2: ?DenyReason, 3: string, 4: ?string} */
    private function evaluate(Ticket $ticket, Venue $venue, ?VenueRoom $room, ScanDirection $direction, $now): array
    {
        $fallback = $this->fallbackDirection($direction);
        $deny = fn (DenyReason $r, string $message, ?string $hint = null, ?ScanDirection $dir = null) => [ScanResult::Denied, $dir ?? $fallback, $r, $message, $hint];

        if ($ticket->status === TicketStatus::Cancelled) {
            return $deny(DenyReason::Cancelled, 'This ticket was cancelled and refunded.', 'The booking was cancelled and refunded.');
        }

        $today = Museum::today()->toDateString();
        $visitDate = $ticket->visit_date->toDateString();

        if ($ticket->status === TicketStatus::Expired || $visitDate < $today) {
            return $deny(DenyReason::Expired, 'This ticket has expired — it was valid only on its visit date.', 'It was valid only on its visit date.');
        }
        if ($visitDate > $today) {
            return $deny(DenyReason::WrongDate, "This ticket is valid on {$visitDate}, not today.", 'This ticket is not valid today.');
        }

        /** @var TicketEntitlement|null $entitlement */
        $entitlement = $ticket->entitlements()->where('venue_id', $venue->id)->lockForUpdate()->first();

        if (! $entitlement) {
            return $deny(DenyReason::VenueNotBooked, "{$venue->name} is not included in this ticket.", 'This venue is not part of the ticket.');
        }

        $resolved = $direction === ScanDirection::Auto ? $this->autoDirection($entitlement, $venue, $room) : $direction;

        return $venue->hasRooms()
            ? $this->roomsVenue($ticket, $entitlement, $venue, $room, $resolved, $now)
            : $this->singleVenue($ticket, $entitlement, $venue, $resolved, $now);
    }

    private function roomsVenue(Ticket $ticket, TicketEntitlement $e, Venue $venue, VenueRoom $room, ScanDirection $dir, $now): array
    {
        $total = $venue->rooms()->count();
        $completed = fn () => [ScanResult::Denied, $dir, DenyReason::VenueCompleted,
            "All {$total} {$this->lower($venue)} rooms have been visited on this ticket. {$venue->short_name} access is closed.", 'No re-entry is permitted on this ticket.'];

        if ($dir === ScanDirection::Entry) {
            if ($other = $this->insideElsewhere($ticket, $venue)) {
                return [ScanResult::Denied, $dir, DenyReason::InsideAnotherVenue,
                    "This visitor is still marked inside {$other->venue->name}. Scan them out there first.", 'Scan them out there first.'];
            }
            if ($e->state === EntitlementState::Completed) {
                return $completed();
            }
            if ($e->state === EntitlementState::Inside) {
                $current = $e->currentRoom()->first();

                return $current && $current->id === $room->id
                    ? [ScanResult::Denied, $dir, DenyReason::AlreadyInside, "This visitor is already inside room {$room->number}.", 'Scan the exit before entering again.']
                    : [ScanResult::Denied, $dir, DenyReason::InsideAnotherRoom, "Still marked inside room {$current?->number}. Scan the exit there first.", 'Scan them out of that room first.'];
            }
            if ($ticket->roomVisits()->where('venue_room_id', $room->id)->exists()) {
                return [ScanResult::Denied, $dir, DenyReason::RoomAlreadyUsed, "Room {$room->number} has already been visited on this ticket.", 'Each room may be entered once per ticket.'];
            }

            $ticket->roomVisits()->create(['venue_room_id' => $room->id, 'entered_at' => $now]);
            $e->update([
                'state' => EntitlementState::Inside,
                'current_room_id' => $room->id,
                'entered_at' => $e->entered_at ?? $now,
            ]);

            return [ScanResult::Allowed, $dir, null, "Entry allowed · {$venue->short_name} room {$room->number}", null];
        }

        // Exit
        if ($e->state === EntitlementState::Completed) {
            return $completed();
        }
        if ($e->state !== EntitlementState::Inside || $e->current_room_id !== $room->id) {
            return [ScanResult::Denied, $dir, DenyReason::NotInside, "No entry recorded for room {$room->number}. Scan the entry first.", 'Scan the entry first.'];
        }

        $ticket->roomVisits()->where('venue_room_id', $room->id)->update(['exited_at' => $now]);
        $done = $e->rooms_completed + 1;
        $e->update([
            'state' => $done >= $total ? EntitlementState::Completed : EntitlementState::Pending,
            'current_room_id' => null,
            'rooms_completed' => $done,
            'exited_at' => $now,
        ]);
        $left = $total - $done;

        return [ScanResult::Allowed, $dir, null, $left > 0
            ? "Exit allowed · {$venue->short_name} room {$room->number} · {$left} room(s) left"
            : "Exit recorded · all {$total} rooms complete, {$this->lower($venue)} now closed for this ticket", null];
    }

    private function singleVenue(Ticket $ticket, TicketEntitlement $e, Venue $venue, ScanDirection $dir, $now): array
    {
        $completed = [ScanResult::Denied, $dir, DenyReason::VenueCompleted,
            "{$venue->name} has already been visited on this ticket. Re-entry is not permitted.", 'No re-entry is permitted on this ticket.'];

        if ($dir === ScanDirection::Entry) {
            if ($other = $this->insideElsewhere($ticket, $venue)) {
                return [ScanResult::Denied, $dir, DenyReason::InsideAnotherVenue,
                    "This visitor is still marked inside {$other->venue->name}. Scan them out there first.", 'Scan them out there first.'];
            }
            if ($e->state === EntitlementState::Completed) {
                return $completed;
            }
            if ($e->state === EntitlementState::Inside) {
                return [ScanResult::Denied, $dir, DenyReason::AlreadyInside, "This visitor is already inside {$venue->name}.", 'Scan the exit before entering again.'];
            }

            $e->update(['state' => EntitlementState::Inside, 'entered_at' => $now]);

            return [ScanResult::Allowed, $dir, null, "Entry allowed · {$venue->name}", null];
        }

        if ($e->state === EntitlementState::Completed) {
            return $completed;
        }
        if ($e->state !== EntitlementState::Inside) {
            return [ScanResult::Denied, $dir, DenyReason::NotInside, "No entry recorded for {$venue->name}. Scan the entry first.", 'Scan the entry first.'];
        }

        $e->update(['state' => EntitlementState::Completed, 'exited_at' => $now]);

        return [ScanResult::Allowed, $dir, null, "Exit recorded · {$venue->name} complete", null];
    }

    private function lower(Venue $venue): string
    {
        return mb_strtolower($venue->short_name ?: $venue->name);
    }

    private function autoDirection(TicketEntitlement $e, Venue $venue, ?VenueRoom $room): ScanDirection
    {
        if ($e->state !== EntitlementState::Inside) {
            return ScanDirection::Entry;
        }

        return ! $venue->hasRooms() || $e->current_room_id === $room?->id ? ScanDirection::Exit : ScanDirection::Entry;
    }

    private function fallbackDirection(ScanDirection $direction): ScanDirection
    {
        return $direction === ScanDirection::Exit ? ScanDirection::Exit : ScanDirection::Entry;
    }

    private function insideElsewhere(Ticket $ticket, Venue $venue): ?TicketEntitlement
    {
        return $ticket->entitlements()->with('venue')
            ->where('venue_id', '!=', $venue->id)
            ->where('state', EntitlementState::Inside)
            ->first();
    }
}
