<?php

namespace Tests\Feature;

use Tests\TestCase;

class ApiSetupTest extends TestCase
{
    public function test_health_endpoint_reports_ok(): void
    {
        $this->getJson('/api/v1/health')
            ->assertOk()
            ->assertJsonPath('data.status', 'ok')
            ->assertJsonPath('data.database', 'ok')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_unknown_api_route_uses_the_error_shape(): void
    {
        $this->getJson('/api/v1/does-not-exist')
            ->assertNotFound()
            ->assertExactJson(['message' => 'Not found.', 'code' => 'NOT_FOUND']);
    }

    public function test_wrong_method_uses_the_error_shape(): void
    {
        $this->postJson('/api/v1/health')
            ->assertStatus(405)
            ->assertJsonPath('code', 'METHOD_NOT_ALLOWED');
    }

    public function test_cors_allows_only_the_frontend_origin(): void
    {
        $frontend = config('cors.allowed_origins')[0];

        $this->withHeaders(['Origin' => $frontend])
            ->getJson('/api/v1/health')
            ->assertHeader('Access-Control-Allow-Origin', $frontend);

        // A foreign origin is never echoed back, so browsers block the response.
        $response = $this->withHeaders(['Origin' => 'https://evil.example'])->getJson('/api/v1/health');
        $this->assertNotSame('https://evil.example', $response->headers->get('Access-Control-Allow-Origin'));
    }
}
