<?php

return [

    // The museum's local timezone; decides what "today" means for visit dates.
    'timezone' => env('MUSEUM_TIMEZONE', 'Asia/Kolkata'),

    'otp' => [
        'length' => 6,
        'ttl_seconds' => (int) env('OTP_TTL_SECONDS', 300),
        'max_attempts' => (int) env('OTP_MAX_ATTEMPTS', 5),
        'resend_seconds' => (int) env('OTP_RESEND_SECONDS', 45),
        // Local development only: return the code in the API response ("Development mode").
        'expose_in_response' => (bool) env('OTP_EXPOSE_IN_RESPONSE', false),
    ],

    'tokens' => [
        'visitor_days' => (int) env('VISITOR_TOKEN_DAYS', 30),
        'staff_hours' => (int) env('STAFF_TOKEN_HOURS', 12),
    ],

    'sms' => [
        'driver' => env('SMS_DRIVER', 'log'),
    ],

    'payment' => [
        'driver' => env('PAYMENT_DRIVER', 'simulated'),
    ],

    'seed_demo_data' => (bool) env('SEED_DEMO_DATA', false),
];
