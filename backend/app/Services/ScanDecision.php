<?php

namespace App\Services;

use App\Enums\DenyReason;
use App\Enums\ScanDirection;
use App\Enums\ScanResult;
use App\Models\Ticket;

/** The answer the gate gets for one scan. Built only by ScanDecisionService. */
final class ScanDecision
{
    public function __construct(
        public readonly ScanResult $result,
        public readonly ScanDirection $direction,
        public readonly ?DenyReason $reason,
        public readonly string $title,
        public readonly string $message,
        public readonly ?string $hint,
        public readonly string $code,
        public readonly ?Ticket $ticket,
        public readonly string $venueSlug,
        public readonly \DateTimeInterface $scannedAt,
    ) {}
}
