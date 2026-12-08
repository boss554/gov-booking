<?php

namespace App\Enums;

enum DenyReason: string
{
    case NotFound = 'NOT_FOUND';
    case Cancelled = 'CANCELLED';
    case WrongDate = 'WRONG_DATE';
    case Expired = 'EXPIRED';
    case VenueNotBooked = 'VENUE_NOT_BOOKED';
    case AlreadyInside = 'ALREADY_INSIDE';
    case InsideAnotherRoom = 'INSIDE_ANOTHER_ROOM';
    case InsideAnotherVenue = 'INSIDE_ANOTHER_VENUE';
    case RoomAlreadyUsed = 'ROOM_ALREADY_USED';
    case VenueCompleted = 'VENUE_COMPLETED';
    case NotInside = 'NOT_INSIDE';

    /** Headline shown on the scanner and short label in the admin scan log. */
    public function title(): string
    {
        return match ($this) {
            self::NotFound => 'Unknown barcode',
            self::Cancelled => 'Ticket cancelled',
            self::WrongDate => 'Wrong day',
            self::Expired => 'Ticket expired',
            self::VenueNotBooked => 'Not booked here',
            self::AlreadyInside => 'Already inside',
            self::InsideAnotherRoom => 'Still inside another room',
            self::InsideAnotherVenue => 'Still inside another venue',
            self::RoomAlreadyUsed => 'Room already visited',
            self::VenueCompleted => 'Already completed',
            self::NotInside => 'No entry recorded',
        };
    }
}
