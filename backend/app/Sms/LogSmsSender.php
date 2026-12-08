<?php

namespace App\Sms;

use Illuminate\Support\Facades\Log;

/** Development driver: writes messages to storage/logs/sms.log instead of sending them. */
class LogSmsSender implements SmsSender
{
    public function send(string $to, string $text): void
    {
        Log::channel('sms')->info("SMS to {$to}: {$text}");
    }
}
