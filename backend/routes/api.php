<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Public;
use App\Http\Controllers\Staff;
use App\Http\Controllers\Visitor;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

/*
| All routes here are served under /api/v1 (see bootstrap/app.php).
| Groups: public, visitor (OTP token), staff (scanner), admin, super admin.
*/

// Setup check shown by the frontend. Uptime probes should use /up instead.
Route::get('health', function () {
    try {
        DB::connection()->getPdo();
        $database = 'ok';
    } catch (Throwable) {
        $database = 'unavailable';
    }

    return response()->json([
        'data' => [
            'status' => $database === 'ok' ? 'ok' : 'degraded',
            'database' => $database,
            'time' => now()->toIso8601String(),
        ],
    ]);
});

// Public
Route::get('venues', [Public\VenueController::class, 'index']);
Route::get('tariff', [Public\TariffController::class, 'index']);
Route::get('settings', [Public\SettingController::class, 'show']);
Route::get('geo/countries', [Public\GeoController::class, 'countries']);
Route::get('geo/states', [Public\GeoController::class, 'states']);
Route::get('faqs', [Public\FaqController::class, 'index']);

// Visitor sign-in (passwordless)
Route::post('auth/otp', [Visitor\OtpController::class, 'request'])->middleware('throttle:otp-request');
Route::post('auth/otp/verify', [Visitor\OtpController::class, 'verify'])->middleware('throttle:otp-verify');

Route::middleware(['auth:sanctum', 'visitor'])->group(function () {
    Route::post('auth/logout', [Visitor\OtpController::class, 'logout']);
    Route::get('me', [Visitor\ProfileController::class, 'show']);
    Route::get('booking-config', [Visitor\BookingConfigController::class, 'show']);
    Route::post('bookings/quote', [Visitor\QuoteController::class, 'store']);
    Route::get('bookings', [Visitor\BookingController::class, 'index']);
    Route::post('bookings', [Visitor\BookingController::class, 'store'])->middleware('throttle:bookings');
    Route::get('bookings/{reference}', [Visitor\BookingController::class, 'show']);
    Route::post('bookings/{reference}/cancel', [Visitor\BookingController::class, 'cancel']);
    Route::get('tickets', [Visitor\TicketController::class, 'index']);
    Route::get('tickets/{code}', [Visitor\TicketController::class, 'show']);
});

// Staff
Route::post('staff/login', [Staff\AuthController::class, 'login'])->middleware('throttle:staff-login');

Route::middleware(['auth:sanctum', 'staff'])->prefix('staff')->group(function () {
    Route::post('logout', [Staff\AuthController::class, 'logout']);
    Route::get('me', [Staff\AuthController::class, 'me']);
    Route::post('scans', [Staff\ScanController::class, 'store'])->middleware('throttle:scans');
});

// Admin (admin + super admin)
Route::middleware(['auth:sanctum', 'staff:admin,superadmin'])->prefix('admin')->group(function () {
    Route::get('overview', [Admin\OverviewController::class, 'show']);
    Route::post('expiry-sweep', Admin\ExpirySweepController::class);
    Route::get('bookings', [Admin\BookingController::class, 'index']);
    Route::get('bookings/{reference}', [Admin\BookingController::class, 'show']);
    Route::get('tickets', [Admin\TicketController::class, 'index']);
    Route::get('scans', [Admin\ScanLogController::class, 'index']);
    Route::get('visitors', [Admin\VisitorController::class, 'index']);

    // Super admin only
    Route::middleware('staff:superadmin')->group(function () {
        Route::get('tariff', [Admin\TariffController::class, 'show']);
        Route::put('tariff', [Admin\TariffController::class, 'update']);
        Route::get('staff', [Admin\StaffController::class, 'index']);
        Route::post('staff', [Admin\StaffController::class, 'store']);
        Route::patch('staff/{user}', [Admin\StaffController::class, 'update']);
        Route::delete('staff/{user}', [Admin\StaffController::class, 'destroy']);
        Route::get('venues', [Admin\VenueController::class, 'index']);
        Route::post('venues', [Admin\VenueController::class, 'store']);
        Route::post('venues/reorder', [Admin\VenueController::class, 'reorder']);
        Route::patch('venues/{venue:slug}', [Admin\VenueController::class, 'update']);
        Route::delete('venues/{venue:slug}', [Admin\VenueController::class, 'destroy']);
        Route::get('faqs', [Admin\FaqController::class, 'index']);
        Route::post('faqs', [Admin\FaqController::class, 'store']);
        Route::patch('faqs/{faq}', [Admin\FaqController::class, 'update']);
        Route::delete('faqs/{faq}', [Admin\FaqController::class, 'destroy']);
        Route::get('gates', [Admin\GateController::class, 'index']);
        Route::post('gates', [Admin\GateController::class, 'store']);
        Route::patch('gates/{gate}', [Admin\GateController::class, 'update']);
        Route::delete('gates/{gate}', [Admin\GateController::class, 'destroy']);
        Route::get('settings', [Admin\SettingController::class, 'show']);
        Route::put('settings', [Admin\SettingController::class, 'update']);
    });
});
