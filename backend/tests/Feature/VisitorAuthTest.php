<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VisitorAuthTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        config(['museum.otp.expose_in_response' => true]);
    }

    public function test_code_is_sent_and_exposed_in_development_mode(): void
    {
        $this->postJson('/api/v1/auth/otp', ['country_code' => '+91', 'mobile' => '98765 00001'])
            ->assertOk()
            ->assertJsonPath('data.mobile', '+919876500001')
            ->assertJsonPath('data.resend_in', 45)
            ->assertJsonStructure(['data' => ['dev_code']]);
    }

    public function test_invalid_indian_number_is_rejected(): void
    {
        $this->postJson('/api/v1/auth/otp', ['country_code' => '+91', 'mobile' => '12345'])
            ->assertStatus(422)->assertJsonPath('code', 'VALIDATION_FAILED')->assertJsonValidationErrors('mobile');
    }

    public function test_resend_is_blocked_during_cooldown(): void
    {
        $this->postJson('/api/v1/auth/otp', ['country_code' => '+91', 'mobile' => '9876500001'])->assertOk();
        $this->postJson('/api/v1/auth/otp', ['country_code' => '+91', 'mobile' => '9876500001'])
            ->assertStatus(429)->assertJsonPath('code', 'OTP_COOLDOWN');
    }

    public function test_wrong_code_counts_down_then_locks(): void
    {
        $this->postJson('/api/v1/auth/otp', ['country_code' => '+91', 'mobile' => '9876500001']);

        $this->postJson('/api/v1/auth/otp/verify', ['mobile' => '+919876500001', 'code' => '000000'])
            ->assertStatus(422)->assertJsonPath('code', 'OTP_INVALID')
            ->assertJsonPath('attempts_left', 4)->assertJsonPath('message', 'Incorrect code. 4 attempt(s) left.');

        foreach (range(1, 4) as $i) {
            $response = $this->postJson('/api/v1/auth/otp/verify', ['mobile' => '+919876500001', 'code' => '000000']);
        }
        $response->assertJsonPath('code', 'OTP_LOCKED');
    }

    public function test_correct_code_signs_in_and_token_works(): void
    {
        $code = $this->postJson('/api/v1/auth/otp', ['country_code' => '+91', 'mobile' => '9876500001'])->json('data.dev_code');

        $token = $this->postJson('/api/v1/auth/otp/verify', ['mobile' => '+919876500001', 'code' => $code])
            ->assertOk()->assertJsonPath('data.is_new', true)->json('data.token');

        $this->getJson('/api/v1/me', ['Authorization' => "Bearer {$token}"])
            ->assertOk()->assertJsonPath('data.mobile', '+919876500001');

        // Codes are single use.
        $this->postJson('/api/v1/auth/otp/verify', ['mobile' => '+919876500001', 'code' => $code])->assertJsonPath('code', 'OTP_EXPIRED');
    }

    public function test_booking_routes_need_a_visitor_session(): void
    {
        $this->getJson('/api/v1/booking-config')->assertStatus(401)->assertJsonPath('code', 'UNAUTHENTICATED');
    }
}
