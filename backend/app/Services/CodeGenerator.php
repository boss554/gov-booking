<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Ticket;

/** Random, unambiguous codes (no 0/O/1/I) for references and barcodes. */
class CodeGenerator
{
    private const ALPHABET = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';

    public function random(int $length): string
    {
        $out = '';
        for ($i = 0; $i < $length; $i++) {
            $out .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }

        return $out;
    }

    /** MHM-2MGU-JUVX */
    public function bookingReference(): string
    {
        do {
            $reference = 'MHM-'.$this->random(4).'-'.$this->random(4);
        } while (Booking::where('reference', $reference)->exists());

        return $reference;
    }

    /** MHM7LAFBN4BGP4 (shown as "MHM 7LAF BN4B GP4") */
    public function ticketCode(): string
    {
        do {
            $code = 'MHM'.$this->random(11);
        } while (Ticket::where('code', $code)->exists());

        return $code;
    }

    /** 2MGU-JUVX-ESM: the booking reference body plus a per-ticket suffix. */
    public function ticketShortRef(string $bookingReference): string
    {
        $base = substr($bookingReference, 4);

        do {
            $ref = $base.'-'.$this->random(3);
        } while (Ticket::where('short_ref', $ref)->exists());

        return $ref;
    }
}
