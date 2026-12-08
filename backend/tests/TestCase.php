<?php

namespace Tests;

use App\Models\User;
use App\Models\Visitor;
use App\Services\BookingService;
use App\Support\Museum;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Bus;

abstract class TestCase extends BaseTestCase
{
    /** Each request re-resolves the bearer token, so one test can switch between visitor/staff tokens. */
    public function json($method, $uri, array $data = [], array $headers = [], $options = 0)
    {
        $this->app['auth']->forgetGuards();

        return parent::json($method, $uri, $data, $headers, $options);
    }

    /** Wednesday 2 September 2026, 10:00 in Mumbai — the day used in the reference video. */
    protected function freezeMuseumDay(string $date = '2026-09-02', string $time = '10:00'): void
    {
        Carbon::setTestNow(Carbon::parse("{$date} {$time}", config('museum.timezone')));
    }

    protected function visitorToken(?Visitor $visitor = null): array
    {
        $visitor ??= Visitor::factory()->create();

        return [$visitor, ['Authorization' => 'Bearer '.$visitor->createToken('visitor', ['visitor'])->plainTextToken]];
    }

    protected function staffToken(User $user): array
    {
        return ['Authorization' => 'Bearer '.$user->createToken('staff', ['staff:'.$user->role->value])->plainTextToken];
    }

    /** The booking from the video: 3 visitors, all venues, 2 Sept 2026 — ₹1,150. */
    protected function videoBookingPayload(array $overrides = []): array
    {
        return array_replace_recursive([
            'visit_date' => Museum::today()->toDateString(),
            'venues' => ['library', 'submarine', 'lightshow'],
            'visitors' => [
                ['name' => 'Arjun Mehta', 'category' => 'adult', 'nationality' => 'indian'],
                ['name' => 'Meera Mehta', 'category' => 'child', 'nationality' => 'indian'],
                ['name' => 'Sofia Rossi', 'category' => 'senior', 'nationality' => 'indian'],
            ],
            'contact' => ['name' => 'Arjun Mehta', 'email' => 'arjun.mehta@example.com', 'country_id' => 101, 'state_id' => 4008, 'city_name' => 'Mumbai'],
        ], $overrides);
    }

    protected function createBooking(?Visitor $visitor = null, array $overrides = [])
    {
        Bus::fake();

        return app(BookingService::class)->create($visitor ?? Visitor::factory()->create(), $this->videoBookingPayload($overrides));
    }
}
