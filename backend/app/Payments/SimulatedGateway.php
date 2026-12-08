<?php

namespace App\Payments;

use App\Models\Booking;
use App\Models\Payment;
use App\Services\CodeGenerator;

/**
 * No real money moves: every charge succeeds with a PAY-XXXXXXXXXX reference.
 * Swap for a real gateway driver via PAYMENT_DRIVER when one is chosen.
 */
class SimulatedGateway implements PaymentGateway
{
    public function __construct(private readonly CodeGenerator $codes) {}

    public function charge(Booking $booking): Payment
    {
        return $booking->payment()->create([
            'provider' => 'simulated',
            'reference' => 'PAY-'.$this->codes->random(10),
            'amount_inr' => $booking->total_inr,
            'status' => 'paid',
            'paid_at' => now(),
        ]);
    }

    public function refund(Payment $payment): void
    {
        $payment->update(['status' => 'refunded', 'refunded_at' => now()]);
    }
}
