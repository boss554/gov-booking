<?php

namespace App\Providers;

use App\Payments\PaymentGateway;
use App\Payments\SimulatedGateway;
use App\Sms\LogSmsSender;
use App\Sms\SmsSender;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Drivers are chosen in .env (SMS_DRIVER, PAYMENT_DRIVER). Only the dev/simulated drivers exist so far.
        $this->app->bind(SmsSender::class, fn () => match (config('museum.sms.driver')) {
            'log' => new LogSmsSender,
            default => throw new RuntimeException('Unknown SMS_DRIVER: '.config('museum.sms.driver')),
        });

        $this->app->bind(PaymentGateway::class, fn ($app) => match (config('museum.payment.driver')) {
            'simulated' => $app->make(SimulatedGateway::class),
            default => throw new RuntimeException('Unknown PAYMENT_DRIVER: '.config('museum.payment.driver')),
        });
    }

    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());

        if ($this->app->isProduction() && (config('app.debug') || config('museum.otp.expose_in_response'))) {
            throw new RuntimeException('APP_DEBUG and OTP_EXPOSE_IN_RESPONSE must be false in production.');
        }

        $mobile = fn (Request $r) => (string) $r->input('country_code').(string) $r->input('mobile');

        RateLimiter::for('otp-request', fn (Request $r) => [
            Limit::perMinutes(10, 3)->by('otp-mobile:'.$mobile($r)),
            Limit::perHour(10)->by('otp-ip:'.$r->ip()),
        ]);

        RateLimiter::for('otp-verify', fn (Request $r) => Limit::perMinutes(10, 10)->by('otp-verify:'.$r->input('mobile').'|'.$r->ip()));

        RateLimiter::for('staff-login', fn (Request $r) => [
            Limit::perMinute(5)->by('staff-login:'.strtolower((string) $r->input('email')).'|'.$r->ip()),
            Limit::perHour(20)->by('staff-login-ip:'.$r->ip()),
        ]);

        RateLimiter::for('scans', fn (Request $r) => Limit::perMinute(120)->by('scans:'.$r->user()?->getAuthIdentifier()));

        RateLimiter::for('bookings', fn (Request $r) => Limit::perMinute(10)->by('bookings:'.$r->user()?->getAuthIdentifier()));

        RateLimiter::for('api', fn (Request $r) => Limit::perMinute(120)->by($r->user()?->getAuthIdentifier() ?: $r->ip()));
    }
}
