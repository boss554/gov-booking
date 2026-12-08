<?php

use App\Models\OtpCode;
use App\Services\ExpiryService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('tickets:expire', function (ExpiryService $expiry) {
    $result = $expiry->run();
    $this->info("Expired {$result['tickets_expired']} ticket(s); bookings: {$result['bookings_completed']} completed, {$result['bookings_expired']} expired.");
})->purpose('Expire tickets whose visit day has passed');

Schedule::command('tickets:expire')->dailyAt('00:05')->timezone(config('museum.timezone'));
Schedule::command('model:prune', ['--model' => [OtpCode::class]])->dailyAt('03:00');
Schedule::command('sanctum:prune-expired --hours=24')->dailyAt('03:10');
