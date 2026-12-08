<?php

namespace App\Services;

use App\Enums\Category;
use App\Enums\Nationality;
use App\Models\Tariff;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** The only code that reads prices. The client never sends an amount. */
class PricingService
{
    /** Price grid for the tariff pages. */
    public function grid(): array
    {
        $venues = Venue::query()->with('tariffs')->orderBy('sort_order')->get();
        $latest = Tariff::query()->with('updatedBy')->latest('updated_at')->first();

        return [
            'updated_at' => $latest?->updated_at?->toIso8601String(),
            'updated_by' => $latest?->updatedBy ? ['name' => $latest->updatedBy->name] : null,
            'rule_count' => Tariff::count(),
            'venues' => $venues->map(fn (Venue $venue) => [
                'slug' => $venue->slug,
                'name' => $venue->name,
                'is_included' => $venue->is_included,
                'prices' => $this->pricesFor($venue->tariffs),
            ])->all(),
        ];
    }

    /**
     * @param  list<string>  $venueSlugs  chosen venues (the garden is always added)
     * @param  list<array{category: string, nationality: string}>  $visitors
     */
    public function quote(array $venueSlugs, array $visitors): Quote
    {
        $venues = Venue::query()
            ->where(fn ($q) => $q->where('is_included', true)->orWhereIn('slug', $venueSlugs))
            ->with('tariffs')->orderBy('sort_order')->get();

        $lines = [];
        $perVisitor = [];
        $visitorPrices = [];
        $garden = 0;
        $venuesTotal = 0;

        foreach ($visitors as $i => $visitor) {
            $perVisitor[$i] = 0;
            $visitorPrices[$i] = [];

            foreach ($venues as $venue) {
                $price = $this->priceOf($venue->tariffs, $visitor['category'], $visitor['nationality']);
                $key = "{$venue->slug}|{$visitor['category']}|{$visitor['nationality']}";

                $lines[$key] ??= [
                    'venue' => $venue->slug,
                    'venue_name' => $venue->name,
                    'category' => $visitor['category'],
                    'nationality' => $visitor['nationality'],
                    'unit_price_inr' => $price,
                    'qty' => 0,
                    'total_inr' => 0,
                ];
                $lines[$key]['qty']++;
                $lines[$key]['total_inr'] += $price;

                $perVisitor[$i] += $price;
                $visitorPrices[$i][$venue->slug] = $price;
                $venue->is_included ? $garden += $price : $venuesTotal += $price;
            }
        }

        // Group lines by venue in display order, as in the basket.
        $order = $venues->pluck('slug')->flip();
        $lines = collect($lines)->sortBy(fn ($l) => $order[$l['venue']])->values()->all();

        return new Quote($lines, array_values($perVisitor), array_values($visitorPrices), $garden, $venuesTotal);
    }

    /**
     * @param  list<array{venue: string, category: string, nationality: string, price_inr: int}>  $prices
     */
    public function update(array $prices, User $by): int
    {
        $venues = Venue::query()->pluck('id', 'slug');
        $changed = 0;

        DB::transaction(function () use ($prices, $by, $venues, &$changed) {
            foreach ($prices as $row) {
                $tariff = Tariff::query()->firstOrNew([
                    'venue_id' => $venues[$row['venue']],
                    'category' => $row['category'],
                    'nationality' => $row['nationality'],
                ]);

                if ($tariff->exists && $tariff->price_inr === (int) $row['price_inr']) {
                    continue;
                }

                $tariff->fill(['price_inr' => (int) $row['price_inr'], 'updated_by' => $by->id])->save();
                $changed++;
            }
        });

        return $changed;
    }

    /** @param Collection<int, Tariff> $tariffs */
    private function pricesFor(Collection $tariffs): array
    {
        $out = [];
        foreach (Nationality::cases() as $nationality) {
            foreach (Category::cases() as $category) {
                $out[$nationality->value][$category->value] = $this->priceOf($tariffs, $category->value, $nationality->value);
            }
        }

        return $out;
    }

    /** @param Collection<int, Tariff> $tariffs */
    private function priceOf(Collection $tariffs, string $category, string $nationality): int
    {
        return (int) $tariffs->first(fn (Tariff $t) => $t->category->value === $category && $t->nationality->value === $nationality)?->price_inr;
    }
}
