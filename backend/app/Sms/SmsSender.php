<?php

namespace App\Sms;

interface SmsSender
{
    public function send(string $to, string $text): void;
}
