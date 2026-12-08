<x-mail::message>
# You're all set

{{ $booking->tickets->count() }} ticket(s) issued for **{{ $booking->visit_date->format('l, j F Y') }}**.

Booking reference: **{{ $booking->reference }}**

<x-mail::table>
| Visitor | Ticket |
| :-- | :-- |
@foreach ($booking->tickets as $ticket)
| {{ $ticket->holder_name }} | {{ $ticket->code_display }} |
@endforeach
</x-mail::table>

Staff scan each barcode on the way in and on the way out. Tickets are valid only on the booked day.

<x-mail::button :url="$walletUrl">
Open my tickets
</x-mail::button>

Total paid: ₹{{ number_format($booking->total_inr) }}

{{ config('app.name') }}
</x-mail::message>
