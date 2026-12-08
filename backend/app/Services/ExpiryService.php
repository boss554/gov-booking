<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\TicketStatus;
use App\Models\Booking;
use App\Models\Ticket;
use App\Support\Museum;
use Illuminate\Support\Facades\DB;

/**
 * Tickets are valid only on their visit day. After it passes:
 * unused/partly used tickets -> expired; bookings -> completed (something used) or expired.
 */
class ExpiryService
{
    /** @return array{tickets_expired: int, bookings_expired: int, bookings_completed: int} */
    public function run(): array
    {
        $today = Museum::today()->toDateString();

        return DB::transaction(function () use ($today) {
            $bookings = Booking::query()
                ->where('status', BookingStatus::Confirmed)
                ->whereDate('visit_date', '<', $today)
                ->with('tickets')
                ->get();

            $completed = 0;
            $expired = 0;

            foreach ($bookings as $booking) {
                $used = $booking->tickets->contains(fn (Ticket $t) => in_array($t->status, [TicketStatus::PartlyUsed, TicketStatus::FullyUsed], true));
                $booking->update(['status' => $used ? BookingStatus::Completed : BookingStatus::Expired]);
                $used ? $completed++ : $expired++;
            }

            $tickets = Ticket::query()
                ->whereDate('visit_date', '<', $today)
                ->whereIn('status', [TicketStatus::Active, TicketStatus::PartlyUsed])
                ->update(['status' => TicketStatus::Expired]);

            return ['tickets_expired' => $tickets, 'bookings_expired' => $expired, 'bookings_completed' => $completed];
        });
    }
}
