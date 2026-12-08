<?php

namespace App\Payments;

use App\Models\Booking;
use App\Models\Payment;

interface PaymentGateway
{
    /** Charge the booking total and return the stored payment. */
    public function charge(Booking $booking): Payment;

    public function refund(Payment $payment): void;
}
