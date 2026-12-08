<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\OtpCode;
use App\Models\Visitor;
use App\Sms\SmsSender;
use Illuminate\Support\Facades\Hash;

/** Passwordless visitor sign-in: 6-digit codes, 5 attempts, 5-minute expiry. */
class OtpService
{
    public function __construct(private readonly SmsSender $sms) {}

    /** @return array{0: OtpCode, 1: string} the stored code and the plain digits */
    public function send(string $mobile, ?string $ip): array
    {
        $cooldown = (int) config('museum.otp.resend_seconds');
        $latest = OtpCode::query()->where('mobile', $mobile)->latest('id')->first();

        if ($latest && $latest->created_at->gt(now()->subSeconds($cooldown))) {
            $wait = $cooldown - (int) $latest->created_at->diffInSeconds(now());

            throw new ApiException('OTP_COOLDOWN', "Please wait {$wait} seconds before requesting a new code.", 429, ['resend_in' => max(1, $wait)]);
        }

        // Older codes stop working as soon as a new one is issued.
        OtpCode::query()->where('mobile', $mobile)->whereNull('consumed_at')->update(['attempts_left' => 0]);

        $length = (int) config('museum.otp.length');
        $plain = str_pad((string) random_int(0, 10 ** $length - 1), $length, '0', STR_PAD_LEFT);

        $otp = OtpCode::create([
            'mobile' => $mobile,
            'code_hash' => Hash::make($plain),
            'attempts_left' => config('museum.otp.max_attempts'),
            'expires_at' => now()->addSeconds((int) config('museum.otp.ttl_seconds')),
            'ip_address' => $ip,
        ]);

        $this->sms->send($mobile, "Your Maritime Heritage Museum verification code is {$plain}. It expires in five minutes.");

        return [$otp, $plain];
    }

    public function verify(string $mobile, string $code): Visitor
    {
        $otp = OtpCode::query()->where('mobile', $mobile)->whereNull('consumed_at')->latest('id')->first();

        if (! $otp || $otp->expires_at->isPast()) {
            throw new ApiException('OTP_EXPIRED', 'This code has expired. Request a new one.');
        }

        if ($otp->attempts_left <= 0) {
            throw new ApiException('OTP_LOCKED', 'Too many incorrect attempts. Request a new code.', 422, ['attempts_left' => 0]);
        }

        if (! Hash::check($code, $otp->code_hash)) {
            $otp->decrement('attempts_left');
            $left = $otp->attempts_left;

            if ($left <= 0) {
                throw new ApiException('OTP_LOCKED', 'Too many incorrect attempts. Request a new code.', 422, ['attempts_left' => 0]);
            }

            throw new ApiException('OTP_INVALID', "Incorrect code. {$left} attempt(s) left.", 422, ['attempts_left' => $left]);
        }

        $otp->update(['consumed_at' => now()]);

        $visitor = Visitor::query()->firstOrCreate(['mobile' => $mobile]);
        $visitor->update(['last_login_at' => now()]);

        return $visitor;
    }
}
