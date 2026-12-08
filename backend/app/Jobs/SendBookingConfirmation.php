<?php

namespace App\Jobs;

use App\Mail\BookingConfirmedMail;
use App\Models\Booking;
use App\Models\Delivery;
use App\Sms\SmsSender;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** E-mails and texts the tickets, recording each delivery's status. */
class SendBookingConfirmation implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [30, 120];

    public function __construct(public readonly int $bookingId) {}

    public function handle(SmsSender $sms): void
    {
        $booking = Booking::query()->with(['tickets', 'deliveries'])->findOrFail($this->bookingId);

        foreach ($booking->deliveries->where('status', '!=', 'sent') as $delivery) {
            if ($delivery->channel === 'email') {
                Mail::to($delivery->recipient)->send(new BookingConfirmedMail($booking));
            } else {
                $count = $booking->tickets->count();
                $sms->send($delivery->recipient, "Maritime Heritage Museum: booking {$booking->reference} confirmed for {$booking->visit_date->format('j M Y')}. {$count} ticket(s) are in My tickets.");
            }

            $delivery->update(['status' => 'sent', 'sent_at' => now(), 'error' => null]);
        }
    }

    public function failed(Throwable $e): void
    {
        Delivery::query()->where('booking_id', $this->bookingId)->where('status', '!=', 'sent')
            ->update(['status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 255)]);
    }
}
