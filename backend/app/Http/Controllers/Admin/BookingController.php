<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\BookingResource;
use App\Http\Resources\BookingSummaryResource;
use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class BookingController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(BookingStatus::class)],
            'venue' => ['nullable', 'string', 'exists:venues,slug'],
        ]);

        $bookings = Booking::query()
            ->search($filters['search'] ?? null)
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['venue'] ?? null, fn ($q, $slug) => $q->whereHas('venues', fn ($v) => $v->where('slug', $slug)))
            ->with(['visitor', 'venues', 'tickets'])
            ->latest()
            ->paginate(25)->withQueryString();

        return BookingSummaryResource::collection($bookings);
    }

    public function show(string $reference): BookingResource
    {
        $booking = Booking::query()->where('reference', $reference)->with([...BookingResource::RELATIONS, 'visitor'])->firstOrFail();

        return new BookingResource($booking);
    }
}
