<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScannerTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private array $auth;

    private Ticket $ticket;

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeMuseumDay();
        $this->auth = $this->staffToken(User::where('email', 'scanner@museum.local')->first());
        $this->ticket = $this->createBooking()->tickets()->where('holder_name', 'Sofia Rossi')->first();
    }

    private function scan(string $venue, ?int $room = null, string $direction = 'auto', ?string $code = null)
    {
        return $this->postJson('/api/v1/staff/scans', [
            'code' => $code ?? $this->ticket->code_display, 'venue' => $venue, 'room' => $room, 'direction' => $direction,
        ], $this->auth)->assertOk();
    }

    public function test_the_full_visit_from_the_video(): void
    {
        $this->scan('library', 1)->assertJsonPath('data.result', 'allowed')->assertJsonPath('data.message', 'Entry allowed · Library room 1')
            ->assertJsonPath('data.title', 'Sofia Rossi');
        $this->scan('library', 1, 'entry')->assertJsonPath('data.reason', 'ALREADY_INSIDE');
        $this->scan('library', 2)->assertJsonPath('data.reason', 'INSIDE_ANOTHER_ROOM');
        $this->scan('submarine')->assertJsonPath('data.reason', 'INSIDE_ANOTHER_VENUE');
        $this->scan('library', 1)->assertJsonPath('data.direction', 'exit')->assertJsonPath('data.message', 'Exit allowed · Library room 1 · 5 room(s) left');
        $this->scan('library', 1)->assertJsonPath('data.reason', 'ROOM_ALREADY_USED');

        foreach (range(2, 6) as $room) {
            $this->scan('library', $room)->assertJsonPath('data.result', 'allowed');
            $exit = $this->scan('library', $room)->assertJsonPath('data.result', 'allowed');
        }
        $exit->assertJsonPath('data.message', 'Exit recorded · all 6 rooms complete, library now closed for this ticket')
            ->assertJsonPath('data.ticket.this_venue.state', 'completed');
        $this->scan('library', 3)->assertJsonPath('data.reason', 'VENUE_COMPLETED');

        $this->scan('submarine')->assertJsonPath('data.message', 'Entry allowed · Submarine Walkthrough');
        $this->scan('submarine')->assertJsonPath('data.message', 'Exit recorded · Submarine Walkthrough complete');
        $this->scan('submarine')->assertJsonPath('data.reason', 'VENUE_COMPLETED');

        $this->scan('lightshow', null, 'exit')->assertJsonPath('data.reason', 'NOT_INSIDE');
        $this->scan('lightshow')->assertJsonPath('data.result', 'allowed');
        $this->scan('lightshow')->assertJsonPath('data.result', 'allowed');

        $this->assertSame('fully_used', $this->ticket->fresh()->status->value);
        $this->assertDatabaseCount('scan_events', 23);
    }

    public function test_entitlements_are_per_ticket(): void
    {
        $this->scan('library', 1);
        $other = $this->ticket->booking->tickets()->where('holder_name', 'Meera Mehta')->first();

        $this->scan('library', 1, 'auto', $other->code)->assertJsonPath('data.result', 'allowed')->assertJsonPath('data.title', 'Meera Mehta');
    }

    public function test_rejection_reasons(): void
    {
        $this->scan('library', 1, 'auto', 'MHM 4K9T X2WP Q88')->assertJsonPath('data.reason', 'NOT_FOUND')->assertJsonPath('data.ticket', null);

        $cancelled = $this->createBooking();
        app(BookingService::class)->cancel($cancelled);
        $this->scan('library', 1, 'auto', $cancelled->tickets()->first()->code)->assertJsonPath('data.reason', 'CANCELLED');

        $tomorrow = $this->createBooking(null, ['visit_date' => '2026-09-03']);
        $this->scan('library', 1, 'auto', $tomorrow->tickets()->first()->code)
            ->assertJsonPath('data.reason', 'WRONG_DATE')->assertJsonPath('data.message', 'This ticket is valid on 2026-09-03, not today.');

        $gardenOnly = $this->createBooking(null, ['venues' => ['submarine']]);
        $this->scan('library', 1, 'auto', $gardenOnly->tickets()->first()->code)->assertJsonPath('data.reason', 'VENUE_NOT_BOOKED');

        $this->freezeMuseumDay('2026-09-04');
        $this->scan('library', 1)->assertJsonPath('data.reason', 'EXPIRED');
    }

    public function test_room_is_required_for_the_library(): void
    {
        $this->postJson('/api/v1/staff/scans', ['code' => $this->ticket->code, 'venue' => 'library', 'direction' => 'auto'], $this->auth)
            ->assertStatus(422)->assertJsonValidationErrors('room');
    }

    public function test_gate_restricted_account_only_scans_its_venue(): void
    {
        $auth = $this->staffToken(User::where('email', 'submarine.gate@museum.local')->first());

        $this->getJson('/api/v1/staff/me', $auth)->assertJsonCount(1, 'data.scan_venues')->assertJsonPath('data.scan_venues.0.slug', 'submarine');
        $this->postJson('/api/v1/staff/scans', ['code' => $this->ticket->code, 'venue' => 'library', 'room' => 1, 'direction' => 'auto'], $auth)
            ->assertStatus(403)->assertJsonPath('code', 'GATE_NOT_ALLOWED');
    }

    public function test_visitor_tokens_cannot_scan(): void
    {
        [, $auth] = $this->visitorToken();

        $this->postJson('/api/v1/staff/scans', ['code' => 'x', 'venue' => 'library', 'room' => 1, 'direction' => 'auto'], $auth)->assertForbidden();
    }
}
