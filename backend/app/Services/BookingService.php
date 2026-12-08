<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\EntitlementState;
use App\Enums\TicketStatus;
use App\Exceptions\ApiException;
use App\Jobs\SendBookingConfirmation;
use App\Models\Booking;
use App\Models\Setting;
use App\Models\Ticket;
use App\Models\Venue;
use App\Models\Visitor;
use App\Payments\PaymentGateway;
use App\Support\Museum;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class BookingService
{
    public function __construct(
        private readonly PricingService $pricing,
        private readonly CodeGenerator $codes,
        private readonly PaymentGateway $payments,
    ) {}

    /** Limits the booking wizard needs: date window, closed weekday, bookable venues. */
    public function config(): array
    {
        $today = Museum::today();
        $max = $today->copy()->addDays((int) Setting::get('advance_days'));

        return [
            'today' => $today->toDateString(),
            'min_date' => $this->sameDayOpen() ? $today->toDateString() : $today->copy()->addDay()->toDateString(),
            'max_date' => $max->toDateString(),
            'closing_weekday' => Setting::get('closing_weekday'),
            'same_day_open' => $this->sameDayOpen(),
            'same_day_cutoff' => Setting::get('same_day_cutoff'),
            'max_visitors' => (int) Setting::get('max_visitors'),
            'venues' => Venue::query()->selectable()->orderBy('sort_order')->get()->map(fn (Venue $v) => [
                'slug' => $v->slug,
                'name' => $v->name,
                'is_bookable' => $v->is_bookable,
                'sold_out_dates' => $this->soldOutDates($v, $today, $max),
            ])->all(),
        ];
    }

    /** Returns a visitor-facing error for an unacceptable visit date, or null. */
    public function dateError(string $date): ?string
    {
        try {
            $day = Carbon::createFromFormat('Y-m-d', $date, Museum::timezone())->startOfDay();
        } catch (\Throwable) {
            return 'Choose the day you want to visit.';
        }

        $today = Museum::today();

        if ($day->lt($today)) {
            return 'Choose a date from today onwards.';
        }
        if ($day->equalTo($today) && ! $this->sameDayOpen()) {
            return 'Same-day bookings close at '.Setting::get('same_day_cutoff').'. Choose another day.';
        }
        if ($day->gt($today->copy()->addDays((int) Setting::get('advance_days')))) {
            return 'You can book up to '.Setting::get('advance_days').' days ahead.';
        }
        if ($day->isoWeekday() === (int) Setting::get('closing_weekday')) {
            return 'The museum is closed on '.$day->format('l').'s.';
        }

        return null;
    }

    /**
     * @param  array{visit_date: string, venues: list<string>, visitors: list<array{name: string, category: string, nationality: string}>, contact: array{name: string, email: string, country_id: int, state_id?: int|null, city_name: string}}  $data
     */
    public function create(Visitor $visitor, array $data): Booking
    {
        $booking = DB::transaction(function () use ($visitor, $data) {
            $venues = Venue::query()
                ->where(fn ($q) => $q->where('is_included', true)->orWhereIn('slug', $data['venues']))
                ->orderBy('sort_order')->lockForUpdate()->get();

            foreach ($venues as $venue) {
                if (! $venue->is_bookable && ! $venue->is_included) {
                    throw new ApiException('VENUE_UNAVAILABLE', "{$venue->name} is not taking bookings right now.", 409, ['venue' => $venue->slug]);
                }
                $this->assertCapacity($venue, $data['visit_date'], count($data['visitors']));
            }

            $quote = $this->pricing->quote($data['venues'], $data['visitors']);
            $reference = $this->codes->bookingReference();

            $booking = Booking::create([
                'reference' => $reference,
                'visitor_id' => $visitor->id,
                'visit_date' => $data['visit_date'],
                'status' => BookingStatus::Confirmed,
                'contact_name' => $data['contact']['name'],
                'contact_email' => $data['contact']['email'],
                'contact_mobile' => $visitor->mobile,
                'country_id' => $data['contact']['country_id'],
                'state_id' => $data['contact']['state_id'] ?? null,
                'city_name' => $data['contact']['city_name'],
                'garden_total_inr' => $quote->gardenTotal,
                'venues_total_inr' => $quote->venuesTotal,
                'total_inr' => $quote->total(),
            ]);

            $booking->venues()->attach($venues->pluck('id'));

            foreach ($data['visitors'] as $i => $person) {
                $ticket = $booking->tickets()->create([
                    'code' => $this->codes->ticketCode(),
                    'short_ref' => $this->codes->ticketShortRef($reference),
                    'position' => $i + 1,
                    'holder_name' => $person['name'],
                    'category' => $person['category'],
                    'nationality' => $person['nationality'],
                    'visit_date' => $data['visit_date'],
                    'status' => TicketStatus::Active,
                ]);

                foreach ($venues as $venue) {
                    $ticket->entitlements()->create(['venue_id' => $venue->id, 'state' => EntitlementState::Pending]);
                    $ticket->items()->create([
                        'booking_id' => $booking->id,
                        'venue_id' => $venue->id,
                        'category' => $person['category'],
                        'nationality' => $person['nationality'],
                        'unit_price_inr' => $quote->visitorPrices[$i][$venue->slug],
                    ]);
                }
            }

            $this->payments->charge($booking);

            $booking->deliveries()->createMany([
                ['channel' => 'email', 'recipient' => $booking->contact_email, 'status' => 'queued'],
                ['channel' => 'sms', 'recipient' => $booking->contact_mobile, 'status' => 'queued'],
            ]);

            $visitor->update([
                'name' => $data['contact']['name'],
                'email' => $data['contact']['email'],
                'country_id' => $data['contact']['country_id'],
                'state_id' => $data['contact']['state_id'] ?? null,
                'city_name' => $data['contact']['city_name'],
            ]);

            return $booking;
        });

        SendBookingConfirmation::dispatch($booking->id)->afterCommit();

        return $booking;
    }

    public function cancel(Booking $booking): Booking
    {
        if (! $booking->isCancellable()) {
            $reason = match (true) {
                $booking->status === BookingStatus::Cancelled => 'ALREADY_CANCELLED',
                $booking->status !== BookingStatus::Confirmed,
                $booking->visit_date->toDateString() < Museum::today()->toDateString() => 'PAST_DATE',
                default => 'ALREADY_USED',
            };

            throw new ApiException('BOOKING_NOT_CANCELLABLE', 'This booking can no longer be cancelled.', 409, ['reason' => $reason]);
        }

        DB::transaction(function () use ($booking) {
            $booking->update(['status' => BookingStatus::Cancelled, 'cancelled_at' => now()]);
            $booking->tickets()->update(['status' => TicketStatus::Cancelled]);

            if ($payment = $booking->payment()->first()) {
                $this->payments->refund($payment);
            }
        });

        return $booking->refresh();
    }

    private function sameDayOpen(): bool
    {
        return Museum::now()->format('H:i') < Setting::get('same_day_cutoff');
    }

    private function assertCapacity(Venue $venue, string $date, int $adding): void
    {
        if ($venue->daily_capacity === null) {
            return;
        }

        $taken = $this->ticketsForVenueQuery($venue)->whereDate('tickets.visit_date', $date)->count();

        if ($taken + $adding > $venue->daily_capacity) {
            throw new ApiException('CAPACITY_REACHED', "{$venue->name} is full on that day. Choose another date.", 409, ['venue' => $venue->slug]);
        }
    }

    /** @return list<string> */
    private function soldOutDates(Venue $venue, Carbon $from, Carbon $to): array
    {
        if ($venue->daily_capacity === null) {
            return [];
        }

        return $this->ticketsForVenueQuery($venue)
            ->whereBetween('tickets.visit_date', [$from->toDateString(), $to->toDateString()])
            ->selectRaw('tickets.visit_date as day, count(*) as taken')
            ->groupBy('tickets.visit_date')
            ->havingRaw('count(*) >= ?', [$venue->daily_capacity])
            ->pluck('day')
            ->map(fn ($d) => Carbon::parse($d)->toDateString())
            ->all();
    }

    private function ticketsForVenueQuery(Venue $venue)
    {
        return Ticket::query()
            ->join('ticket_entitlements', 'ticket_entitlements.ticket_id', '=', 'tickets.id')
            ->where('ticket_entitlements.venue_id', $venue->id)
            ->where('tickets.status', '!=', TicketStatus::Cancelled->value);
    }
}
