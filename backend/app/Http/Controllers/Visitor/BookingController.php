<?php

namespace App\Http\Controllers\Visitor;

use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Visitor\StoreBookingRequest;
use App\Http\Resources\BookingResource;
use App\Http\Resources\BookingSummaryResource;
use App\Models\Ticket;
use App\Models\Visitor;
use App\Services\BookingService;
use App\Support\Museum;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The signed-in visitor's own bookings only (always scoped through $visitor->bookings()). */
class BookingController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate(['scope' => ['nullable', 'in:upcoming,history']]);
        /** @var Visitor $visitor */
        $visitor = $request->user();

        $bookings = $visitor->bookings()
            ->when(($data['scope'] ?? 'upcoming') === 'upcoming', fn ($q) => $q->upcoming()->orderBy('visit_date'), fn ($q) => $q->history()->latest('visit_date'))
            ->with(['venues', 'tickets'])
            ->limit(100)->get();

        return response()->json([
            'data' => BookingSummaryResource::collection($bookings)->resolve($request),
            'meta' => ['counts' => $this->counts($visitor)],
        ]);
    }

    public function store(StoreBookingRequest $request, BookingService $service): JsonResponse
    {
        $booking = $service->create($request->user(), $request->validated());

        return (new BookingResource($booking->load(BookingResource::RELATIONS)))->response()->setStatusCode(201);
    }

    public function show(Request $request, string $reference): BookingResource
    {
        $booking = $request->user()->bookings()->where('reference', $reference)->with(BookingResource::RELATIONS)->firstOrFail();

        return new BookingResource($booking);
    }

    public function cancel(Request $request, string $reference, BookingService $service): BookingResource
    {
        $booking = $request->user()->bookings()->where('reference', $reference)->firstOrFail();

        return new BookingResource($service->cancel($booking)->load(BookingResource::RELATIONS));
    }

    private function counts(Visitor $visitor): array
    {
        return [
            'upcoming' => $visitor->bookings()->upcoming()->count(),
            'history' => $visitor->bookings()->history()->count(),
            'live_tickets' => Ticket::query()
                ->whereIn('booking_id', $visitor->bookings()->select('id'))
                ->whereIn('status', [TicketStatus::Active, TicketStatus::PartlyUsed])
                ->whereDate('visit_date', '>=', Museum::today()->toDateString())
                ->count(),
        ];
    }
}
