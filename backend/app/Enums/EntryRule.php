<?php

namespace App\Enums;

enum EntryRule: string
{
    /** Garden: always included, never scanned. */
    case AlwaysOpen = 'always_open';
    /** One entry and one exit (submarine, light show). */
    case Single = 'single';
    /** Each numbered room entered once (library). */
    case Rooms = 'rooms';
}
