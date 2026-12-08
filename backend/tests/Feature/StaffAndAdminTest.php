<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffAndAdminTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeMuseumDay();
    }

    private function superadmin(): array
    {
        return $this->staffToken(User::where('email', 'super@museum.local')->first());
    }

    public function test_staff_login_redirects_by_role_and_hides_account_existence(): void
    {
        $this->postJson('/api/v1/staff/login', ['email' => 'scanner@museum.local', 'password' => 'Scan@123'])
            ->assertOk()->assertJsonPath('data.home', '/scanner')->assertJsonPath('data.user.role', 'scanner');
        $this->postJson('/api/v1/staff/login', ['email' => 'super@museum.local', 'password' => 'Super@123'])
            ->assertOk()->assertJsonPath('data.home', '/admin');

        $wrongPassword = $this->postJson('/api/v1/staff/login', ['email' => 'scanner@museum.local', 'password' => 'nope'])->assertStatus(422);
        $noAccount = $this->postJson('/api/v1/staff/login', ['email' => 'ghost@museum.local', 'password' => 'nope'])->assertStatus(422);
        $this->assertSame($wrongPassword->json(), $noAccount->json());
        $this->assertSame('Incorrect e-mail or password', $noAccount->json('message'));
    }

    public function test_roles_gate_the_admin_area(): void
    {
        $scanner = $this->staffToken(User::where('email', 'scanner@museum.local')->first());
        $admin = $this->staffToken(User::factory()->admin()->create());
        [, $visitor] = $this->visitorToken();

        $this->getJson('/api/v1/admin/overview', $scanner)->assertForbidden();
        $this->getJson('/api/v1/admin/overview', $visitor)->assertForbidden();
        $this->getJson('/api/v1/admin/overview', $admin)->assertOk();
        $this->getJson('/api/v1/admin/tariff', $admin)->assertForbidden();
        $this->getJson('/api/v1/admin/tariff', $this->superadmin())->assertOk()->assertJsonPath('data.rule_count', 24);
    }

    public function test_overview_and_lists_reflect_bookings(): void
    {
        $booking = $this->createBooking();
        $auth = $this->superadmin();

        $this->getJson('/api/v1/admin/overview', $auth)->assertOk()
            ->assertJsonPath('data.kpis.bookings_today', 1)->assertJsonPath('data.kpis.revenue_today_inr', 1150)
            ->assertJsonCount(14, 'data.revenue_14d')->assertJsonPath('data.ticket_states.active', 3);

        $this->getJson('/api/v1/admin/bookings?search='.$booking->reference, $auth)->assertJsonCount(1, 'data')->assertJsonPath('meta.total', 1);
        $this->getJson('/api/v1/admin/bookings?search='.$booking->tickets()->first()->code_display, $auth)->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/admin/bookings?status=cancelled', $auth)->assertJsonCount(0, 'data');
        $this->getJson("/api/v1/admin/bookings/{$booking->reference}", $auth)->assertOk()->assertJsonCount(2, 'data.deliveries');
        $this->getJson('/api/v1/admin/tickets?venue=library', $auth)->assertJsonCount(3, 'data')->assertJsonPath('data.0.library.total', 6);
        $this->getJson('/api/v1/admin/visitors', $auth)->assertJsonPath('data.0.lifetime_value_inr', 1150);
        $this->getJson('/api/v1/admin/scans?result=denied', $auth)->assertOk()->assertJsonPath('summary.on_page', 0);
    }

    public function test_tariff_changes_affect_new_quotes_only(): void
    {
        $old = $this->createBooking();

        $this->putJson('/api/v1/admin/tariff', ['prices' => [['venue' => 'garden', 'category' => 'adult', 'nationality' => 'indian', 'price_inr' => 75]]], $this->superadmin())
            ->assertOk()->assertJsonPath('meta.changed', 1);

        $this->assertSame(1150, $old->fresh()->total_inr);
        [, $auth] = $this->visitorToken();
        $this->postJson('/api/v1/bookings/quote', ['venues' => [], 'visitors' => [['category' => 'adult', 'nationality' => 'indian']]], $auth)
            ->assertJsonPath('data.total_inr', 75);
    }

    public function test_staff_accounts_can_be_created_deactivated_and_removed(): void
    {
        $auth = $this->superadmin();

        $id = $this->postJson('/api/v1/admin/staff', [
            'name' => 'Gate Scanner - Light Show', 'email' => 'lightshow.gate@museum.local', 'password' => 'secret1', 'role' => 'scanner', 'venues' => ['lightshow'],
        ], $auth)->assertCreated()->assertJsonPath('data.venues', ['lightshow'])->json('data.id');

        $this->postJson('/api/v1/staff/login', ['email' => 'lightshow.gate@museum.local', 'password' => 'secret1'])->assertOk();

        $this->patchJson("/api/v1/admin/staff/{$id}", ['is_active' => false], $auth)->assertOk()->assertJsonPath('data.is_active', false);
        $this->postJson('/api/v1/staff/login', ['email' => 'lightshow.gate@museum.local', 'password' => 'secret1'])->assertStatus(422);

        $this->deleteJson("/api/v1/admin/staff/{$id}", [], $auth)->assertNoContent();
        $this->assertSoftDeleted('users', ['id' => $id]);

        $self = User::where('email', 'super@museum.local')->value('id');
        $this->deleteJson("/api/v1/admin/staff/{$self}", [], $auth)->assertStatus(409)->assertJsonPath('code', 'CANNOT_MODIFY_SELF');
    }

    public function test_settings_drive_booking_rules(): void
    {
        $auth = $this->superadmin();
        $settings = $this->getJson('/api/v1/admin/settings', $auth)->assertOk()->json('data');
        $settings['hours']['closing_weekday'] = 4; // Thursday
        $settings['venues'][1]['is_bookable'] = false; // submarine

        $this->putJson('/api/v1/admin/settings', $settings, $auth)->assertOk()->assertJsonPath('data.hours.closing_weekday', 4);
        $this->assertSame(4, Setting::get('closing_weekday'));

        [, $visitor] = $this->visitorToken();
        $this->postJson('/api/v1/bookings', $this->videoBookingPayload(['visit_date' => '2026-09-03']), $visitor)
            ->assertStatus(422)->assertJsonValidationErrors(['visit_date' => 'The museum is closed on Thursdays.']);
        $this->postJson('/api/v1/bookings', $this->videoBookingPayload(), $visitor)
            ->assertStatus(409)->assertJsonPath('code', 'VENUE_UNAVAILABLE');
    }

    public function test_expiry_sweep_closes_past_bookings(): void
    {
        $this->createBooking();
        $this->freezeMuseumDay('2026-09-03');

        $this->postJson('/api/v1/admin/expiry-sweep', [], $this->superadmin())
            ->assertOk()->assertJsonPath('data', ['tickets_expired' => 3, 'bookings_expired' => 1, 'bookings_completed' => 0]);
    }
}
