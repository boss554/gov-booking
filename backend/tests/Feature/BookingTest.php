<?php

namespace Tests\Feature;

use App\Jobs\SendBookingConfirmation;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeMuseumDay();
        Bus::fake();
    }

    public function test_quote_matches_the_video_basket(): void
    {
        [, $auth] = $this->visitorToken();
        $payload = $this->videoBookingPayload();

        $this->postJson('/api/v1/bookings/quote', ['venues' => $payload['venues'], 'visitors' => $payload['visitors']], $auth)
            ->assertOk()
            ->assertJsonPath('data.per_visitor_inr', [520, 260, 370])
            ->assertJsonPath('data.garden_total_inr', 100)
            ->assertJsonPath('data.venues_total_inr', 1050)
            ->assertJsonPath('data.total_inr', 1150);
    }

    public function test_foreign_rate_applies_per_visitor(): void
    {
        [, $auth] = $this->visitorToken();

        $this->postJson('/api/v1/bookings/quote', ['venues' => ['library'], 'visitors' => [['category' => 'adult', 'nationality' => 'foreign']]], $auth)
            ->assertOk()->assertJsonPath('data.total_inr', 900); // 300 garden + 600 library
    }

    public function test_booking_is_created_server_priced_with_one_ticket_per_visitor(): void
    {
        [$visitor, $auth] = $this->visitorToken();

        $response = $this->postJson('/api/v1/bookings', $this->videoBookingPayload(['total_inr' => 1]), $auth)
            ->assertCreated()
            ->assertJsonPath('data.total_inr', 1150)
            ->assertJsonPath('data.status', 'confirmed')
            ->assertJsonCount(3, 'data.tickets')
            ->assertJsonPath('data.tickets.0.entitlements.1.rooms_total', 6)
            ->assertJsonPath('data.payment.status', 'paid');

        $this->assertMatchesRegularExpression('/^MHM-[2-9A-Z]{4}-[2-9A-Z]{4}$/', $response->json('data.reference'));
        $this->assertSame('Arjun Mehta', $visitor->fresh()->name);
        Bus::assertDispatched(SendBookingConfirmation::class);
    }

    public function test_closed_day_past_day_and_window_are_rejected(): void
    {
        [, $auth] = $this->visitorToken();

        $this->postJson('/api/v1/bookings', $this->videoBookingPayload(['visit_date' => '2026-09-07']), $auth) // Monday
            ->assertStatus(422)->assertJsonValidationErrors(['visit_date' => 'The museum is closed on Mondays.']);
        $this->postJson('/api/v1/bookings', $this->videoBookingPayload(['visit_date' => '2026-09-01']), $auth)
            ->assertStatus(422)->assertJsonValidationErrors('visit_date');
        $this->postJson('/api/v1/bookings', $this->videoBookingPayload(['visit_date' => '2026-12-30']), $auth)
            ->assertStatus(422)->assertJsonValidationErrors('visit_date');
    }

    public function test_same_day_booking_closes_after_cutoff(): void
    {
        $this->freezeMuseumDay('2026-09-02', '16:30');
        [, $auth] = $this->visitorToken();

        $this->postJson('/api/v1/bookings', $this->videoBookingPayload(), $auth)->assertStatus(422)->assertJsonValidationErrors('visit_date');
        $this->getJson('/api/v1/booking-config', $auth)->assertJsonPath('data.min_date', '2026-09-03');
    }

    public function test_visitor_names_and_contact_are_required(): void
    {
        [, $auth] = $this->visitorToken();
        $payload = $this->videoBookingPayload();
        $payload['visitors'][0]['name'] = '';
        $payload['contact']['state_id'] = null;
        $payload['contact']['city_name'] = '';

        $this->postJson('/api/v1/bookings', $payload, $auth)->assertStatus(422)->assertJsonValidationErrors([
            'visitors.0.name' => "Enter the visitor's full name.",
            'contact.state_id' => 'Enter your state or region.',
            'contact.city_name' => 'Enter your city.',
        ]);
    }

    public function test_capacity_is_enforced(): void
    {
        Venue::where('slug', 'submarine')->update(['daily_capacity' => 3]);
        $this->createBooking();
        [, $auth] = $this->visitorToken();

        $this->postJson('/api/v1/bookings', $this->videoBookingPayload(), $auth)
            ->assertStatus(409)->assertJsonPath('code', 'CAPACITY_REACHED')->assertJsonPath('venue', 'submarine');
    }

    public function test_visitor_sees_and_cancels_only_their_own_bookings(): void
    {
        [$visitor, $auth] = $this->visitorToken();
        $mine = $this->createBooking($visitor);
        $theirs = $this->createBooking();

        $this->getJson('/api/v1/bookings', $auth)->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.counts', ['upcoming' => 1, 'history' => 0, 'live_tickets' => 3]);
        $this->getJson("/api/v1/bookings/{$theirs->reference}", $auth)->assertNotFound();
        $this->postJson("/api/v1/bookings/{$theirs->reference}/cancel", [], $auth)->assertNotFound();

        $this->postJson("/api/v1/bookings/{$mine->reference}/cancel", [], $auth)
            ->assertOk()->assertJsonPath('data.status', 'cancelled')->assertJsonPath('data.tickets.0.status', 'cancelled');
        $this->postJson("/api/v1/bookings/{$mine->reference}/cancel", [], $auth)
            ->assertStatus(409)->assertJsonPath('reason', 'ALREADY_CANCELLED');
        $this->getJson('/api/v1/bookings?scope=history', $auth)->assertJsonCount(1, 'data');
    }

    public function test_ticket_detail_shows_availability(): void
    {
        [$visitor, $auth] = $this->visitorToken();
        $ticket = $this->createBooking($visitor)->tickets()->first();

        $this->getJson("/api/v1/tickets/{$ticket->code}", $auth)->assertOk()
            ->assertJsonPath('data.history', [])
            ->assertJsonPath('data.availability.0.label', '6 rooms left')
            ->assertJsonPath('data.availability.1.label', 'Available');
    }
}
