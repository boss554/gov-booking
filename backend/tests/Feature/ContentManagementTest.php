<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Super admin adds data that then drives the public site, booking and the scanner. */
class ContentManagementTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private array $auth;

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeMuseumDay();
        $this->auth = $this->staffToken(User::where('email', 'super@museum.local')->first());
    }

    private function newVenue(array $overrides = []): array
    {
        return array_replace_recursive([
            'name' => 'Naval Art Gallery', 'short_name' => 'Gallery', 'subtitle' => 'Paintings of the fleet',
            'description' => 'Four rooms of naval paintings.', 'duration_minutes' => 40, 'icon' => 'palette', 'theme' => 'rose',
            'is_bookable' => true, 'daily_capacity' => 200, 'entry_rule' => 'rooms',
            'highlights' => ['Oil paintings from 1700 onwards'], 'rooms' => ['Early fleet', 'Steam era', 'War years', 'Modern navy'],
            'prices' => ['indian' => ['adult' => 90, 'child' => 40, 'senior' => 60], 'foreign' => ['adult' => 400, 'child' => 200, 'senior' => 300]],
        ], $overrides);
    }

    public function test_a_new_venue_appears_everywhere_and_can_be_booked_and_scanned(): void
    {
        $this->postJson('/api/v1/admin/venues', $this->newVenue(), $this->auth)
            ->assertCreated()->assertJsonPath('data.slug', 'gallery')->assertJsonCount(4, 'data.rooms');

        $this->getJson('/api/v1/venues')->assertJsonCount(5, 'data')->assertJsonPath('data.4.theme', 'rose');
        $this->getJson('/api/v1/tariff')->assertJsonPath('data.venues.4.prices.indian.adult', 90);

        [, $visitor] = $this->visitorToken();
        $this->postJson('/api/v1/bookings/quote', ['venues' => ['gallery'], 'visitors' => [['category' => 'adult', 'nationality' => 'indian']]], $visitor)
            ->assertJsonPath('data.total_inr', 140); // 50 garden + 90 gallery

        $ticket = $this->createBooking(null, ['venues' => ['gallery']])->tickets()->first();
        $scanner = $this->staffToken(User::where('email', 'scanner@museum.local')->first());
        $this->getJson('/api/v1/staff/me', $scanner)->assertJsonPath('data.scan_venues.3.slug', 'gallery');
        $this->postJson('/api/v1/staff/scans', ['code' => $ticket->code, 'venue' => 'gallery', 'room' => 1, 'direction' => 'auto'], $scanner)
            ->assertJsonPath('data.message', 'Entry allowed · Gallery room 1');
    }

    public function test_venue_edits_and_protections(): void
    {
        $this->patchJson('/api/v1/admin/venues/library', $this->newVenue(['name' => 'Heritage Library', 'short_name' => 'Library', 'rooms' => ['A', 'B', 'C', 'D', 'E', 'F']]) + ['entry_rule' => null], $this->auth)
            ->assertStatus(422)->assertJsonValidationErrors('entry_rule');

        $data = collect($this->newVenue(['name' => 'Heritage Library', 'short_name' => 'Library', 'rooms' => ['A', 'B', 'C', 'D', 'E', 'F']]))->except('entry_rule')->all();
        $this->patchJson('/api/v1/admin/venues/library', $data, $this->auth)->assertOk()->assertJsonPath('data.rooms.0.name', 'A');

        $this->createBooking();
        $this->deleteJson('/api/v1/admin/venues/library', [], $this->auth)->assertStatus(409)->assertJsonPath('code', 'VENUE_IN_USE');
        $this->deleteJson('/api/v1/admin/venues/garden', [], $this->auth)->assertStatus(409)->assertJsonPath('code', 'VENUE_REQUIRED');

        $this->postJson('/api/v1/admin/venues', $this->newVenue(['entry_rule' => 'single', 'rooms' => null]), $this->auth)->assertStatus(422);
        $single = collect($this->newVenue(['entry_rule' => 'single']))->except('rooms')->all();
        $slug = $this->postJson('/api/v1/admin/venues', $single, $this->auth)->assertCreated()->json('data.slug');
        $this->deleteJson("/api/v1/admin/venues/{$slug}", [], $this->auth)->assertNoContent();
        $this->assertSame(4, Venue::count());
    }

    public function test_faqs_are_managed_and_only_published_ones_are_public(): void
    {
        $this->getJson('/api/v1/faqs')->assertJsonCount(7, 'data');

        $id = $this->postJson('/api/v1/admin/faqs', ['question' => 'Is there a cafe?', 'answer' => 'Yes, at the anchor plaza.', 'is_published' => true], $this->auth)
            ->assertCreated()->json('data.id');
        $this->getJson('/api/v1/faqs')->assertJsonCount(8, 'data')->assertJsonPath('data.7.question', 'Is there a cafe?');

        $this->patchJson("/api/v1/admin/faqs/{$id}", ['question' => 'Is there a cafe?', 'answer' => 'Yes, near the gate.', 'is_published' => false], $this->auth)->assertOk();
        $this->getJson('/api/v1/faqs')->assertJsonCount(7, 'data');
        $this->deleteJson("/api/v1/admin/faqs/{$id}", [], $this->auth)->assertNoContent();
    }

    public function test_gates_can_be_created_and_assigned_to_staff(): void
    {
        $gateId = $this->postJson('/api/v1/admin/gates', ['code' => 'gate-north', 'name' => 'North gate'], $this->auth)
            ->assertCreated()->assertJsonPath('data.code', 'GATE-NORTH')->json('data.id');
        $this->postJson('/api/v1/admin/gates', ['code' => 'GATE-NORTH', 'name' => 'Duplicate'], $this->auth)->assertStatus(422);

        $scanner = User::where('email', 'scanner@museum.local')->first();
        $this->patchJson("/api/v1/admin/staff/{$scanner->id}", ['gate_id' => $gateId], $this->auth)->assertOk()->assertJsonPath('data.gate.code', 'GATE-NORTH');

        $this->deleteJson("/api/v1/admin/gates/{$gateId}", [], $this->auth)->assertNoContent();
        $this->assertNull($scanner->fresh()->gate_id);
    }

    public function test_admin_role_cannot_manage_content(): void
    {
        $admin = $this->staffToken(User::factory()->admin()->create());
        $this->getJson('/api/v1/admin/venues', $admin)->assertForbidden();
        $this->postJson('/api/v1/admin/faqs', [], $admin)->assertForbidden();
    }
}
