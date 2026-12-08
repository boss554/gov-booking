<?php

namespace App\Http\Controllers\Visitor;

use App\Enums\EntitlementState;
use App\Enums\EntryRule;
use App\Enums\ScanResult;
use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\TicketResource;
use App\Models\ScanEvent;
use App\Models\Ticket;
use App\Models\TicketEntitlement;
use App\Support\Museum;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TicketController extends Controller
{
    private const RELATIONS = ['entitlements.venue.rooms', 'roomVisits', 'booking'];

    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate(['live' => ['nullable', 'boolean']]);

        $tickets = Ticket::query()
            ->whereIn('booking_id', $request->user()->bookings()->select('id'))
            ->when($request->boolean('live'), fn ($q) => $q
                ->whereIn('status', [TicketStatus::Active, TicketStatus::PartlyUsed])
                ->whereDate('visit_date', '>=', Museum::today()->toDateString()))
            ->with(self::RELATIONS)
            ->orderBy('visit_date')->orderBy('booking_id')->orderBy('position')
            ->get();

        return TicketResource::collection($tickets);
    }

    public function show(Request $request, string $code): JsonResponse
    {
        $ticket = Ticket::query()
            ->whereIn('booking_id', $request->user()->bookings()->select('id'))
            ->where('code', Museum::normaliseCode($code))
            ->with(self::RELATIONS)
            ->firstOrFail();

        $history = ScanEvent::query()->where('ticket_id', $ticket->id)->where('result', ScanResult::Allowed)
            ->with(['venue', 'room'])->orderBy('id')->get()
            ->map(fn (ScanEvent $e) => [
                'direction' => $e->direction->value,
                'venue' => $e->venue->slug,
                'room' => $e->room?->number,
                'label' => ($e->direction->value === 'entry' ? 'Entered ' : 'Exited ').$e->venue->name.($e->room ? ' · room '.$e->room->number : ''),
                'at' => $e->created_at->toIso8601String(),
            ]);

        $availability = $ticket->entitlements
            ->filter(fn (TicketEntitlement $e) => $e->venue->entry_rule !== EntryRule::AlwaysOpen)
            ->sortBy(fn (TicketEntitlement $e) => $e->venue->sort_order)
            ->map(fn (TicketEntitlement $e) => [
                'venue' => $e->venue->slug,
                'name' => $e->venue->name,
                'label' => match (true) {
                    $e->venue->entry_rule === EntryRule::Rooms && $e->state === EntitlementState::Completed => 'All rooms visited',
                    $e->venue->entry_rule === EntryRule::Rooms => ($e->venue->rooms->count() - $e->rooms_completed).' rooms left',
                    $e->state === EntitlementState::Completed => 'Completed',
                    $e->state === EntitlementState::Inside => 'Inside',
                    default => 'Available',
                },
                'done' => $e->state === EntitlementState::Completed,
            ])->values();

        return response()->json(['data' => array_merge(
            (new TicketResource($ticket))->resolve($request),
            ['history' => $history, 'availability' => $availability],
        )]);
    }
}
