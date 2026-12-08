<?php

namespace App\Services;

/** A priced basket. Built only by PricingService. */
final class Quote
{
    /**
     * @param  list<array{venue: string, venue_name: string, category: string, nationality: string, unit_price_inr: int, qty: int, total_inr: int}>  $lines
     * @param  list<int>  $perVisitor
     * @param  list<array<string, int>>  $visitorPrices  venue slug => unit price, per visitor
     */
    public function __construct(
        public readonly array $lines,
        public readonly array $perVisitor,
        public readonly array $visitorPrices,
        public readonly int $gardenTotal,
        public readonly int $venuesTotal,
    ) {}

    public function total(): int
    {
        return $this->gardenTotal + $this->venuesTotal;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'lines' => $this->lines,
            'per_visitor_inr' => $this->perVisitor,
            'garden_total_inr' => $this->gardenTotal,
            'venues_total_inr' => $this->venuesTotal,
            'total_inr' => $this->total(),
        ];
    }
}
