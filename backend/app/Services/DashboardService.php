<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\EntitlementState;
use App\Enums\ScanResult;
use App\Enums\TicketStatus;
use App\Models\Booking;
use App\Models\ScanEvent;
use App\Models\Ticket;
use App\Models\TicketEntitlement;
use App\Models\Venue;
use App\Support\Museum;
use Illuminate\Support\Carbon;

/** Numbers for the admin Overview page. */
class DashboardService
{
    public function overview(): array
    {
        $tz = Museum::timezone();
        $today = Museum::today();
        [$dayStart, $dayEnd] = [$today->copy()->utc(), $today->copy()->endOfDay()->utc()];
        $paid = fn () => Booking::query()->where('status', '!=', BookingStatus::Cancelled);

        $bookingsToday = $paid()->whereBetween('created_at', [$dayStart, $dayEnd]);
        $from = $today->copy()->subDays(13);

        return [
            'date' => $today->toDateString(),
            'kpis' => [
                'bookings_today' => (clone $bookingsToday)->count(),
                'tickets_today' => Ticket::query()->whereIn('booking_id', (clone $bookingsToday)->select('id'))->count(),
                'revenue_today_inr' => (int) (clone $bookingsToday)->sum('total_inr'),
                'revenue_all_time_inr' => (int) $paid()->sum('total_inr'),
                'scans_today' => ScanEvent::query()->whereBetween('created_at', [$dayStart, $dayEnd])->count(),
                'inside_now' => TicketEntitlement::query()->where('state', EntitlementState::Inside)
                    ->whereHas('ticket', fn ($q) => $q->whereDate('visit_date', $today->toDateString()))->count(),
                'upcoming_bookings' => Booking::query()->upcoming()->count(),
            ],
            'revenue_14d' => $this->daily($from, $today, $paid()->where('created_at', '>=', $from->copy()->utc())->get(['created_at', 'total_inr']),
                fn ($rows) => ['total_inr' => (int) $rows->sum('total_inr')], $tz),
            'gate_activity_14d' => $this->daily($from, $today, ScanEvent::query()->where('created_at', '>=', $from->copy()->utc())->get(['created_at', 'result']),
                fn ($rows) => [
                    'allowed' => $rows->where('result', ScanResult::Allowed)->count(),
                    'denied' => $rows->where('result', ScanResult::Denied)->count(),
                ], $tz),
            'visitor_mix' => $this->visitorMix(),
            'venue_demand' => Venue::query()->selectable()->orderBy('sort_order')->get()
                ->map(fn (Venue $v) => [
                    'venue' => $v->slug,
                    'name' => $v->name,
                    'bookings' => Booking::query()->where('status', '!=', BookingStatus::Cancelled)
                        ->whereHas('venues', fn ($q) => $q->where('venues.id', $v->id))->count(),
                ])->all(),
            'ticket_states' => collect(TicketStatus::cases())->mapWithKeys(fn (TicketStatus $s) => [
                $s->value => Ticket::query()->where('status', $s)->count(),
            ])->all(),
            'latest_bookings' => Booking::query()->with(['visitor', 'venues', 'tickets'])->latest()->limit(8)->get(),
            'latest_scans' => ScanEvent::query()->with(['ticket', 'venue', 'room', 'scannedBy', 'gate'])->latest('id')->limit(8)->get(),
        ];
    }

    private function visitorMix(): array
    {
        $tickets = Ticket::query()->where('status', '!=', TicketStatus::Cancelled)->get(['category', 'nationality']);

        return [
            'adult' => $tickets->where('category.value', 'adult')->count(),
            'child' => $tickets->where('category.value', 'child')->count(),
            'senior' => $tickets->where('category.value', 'senior')->count(),
            'indian' => $tickets->where('nationality.value', 'indian')->count(),
            'foreign' => $tickets->where('nationality.value', 'foreign')->count(),
        ];
    }

    /** One row per local day from $from to $to, gaps filled by $summarise on an empty set. */
    private function daily(Carbon $from, Carbon $to, $rows, callable $summarise, string $tz): array
    {
        $byDay = $rows->groupBy(fn ($row) => $row->created_at->copy()->setTimezone($tz)->toDateString());
        $out = [];

        for ($day = $from->copy(); $day->lte($to); $day->addDay()) {
            $key = $day->toDateString();
            $out[] = ['date' => $key] + $summarise($byDay->get($key, collect()));
        }

        return $out;
    }
}
