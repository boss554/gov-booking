<?php

namespace Database\Seeders;

use App\Models\Tariff;
use App\Models\Venue;
use Illuminate\Database\Seeder;

/** The 24 prices shown in the reference video (₹, per visitor). */
class TariffSeeder extends Seeder
{
    public function run(): void
    {
        $prices = [
            'garden' => ['indian' => [50, 20, 30], 'foreign' => [300, 150, 200]],
            'library' => ['indian' => [120, 60, 80], 'foreign' => [600, 350, 450]],
            'submarine' => ['indian' => [200, 100, 150], 'foreign' => [900, 500, 700]],
            'lightshow' => ['indian' => [150, 80, 110], 'foreign' => [750, 400, 550]],
        ];

        foreach ($prices as $slug => $byNationality) {
            $venue = Venue::query()->where('slug', $slug)->firstOrFail();

            foreach ($byNationality as $nationality => [$adult, $child, $senior]) {
                foreach (['adult' => $adult, 'child' => $child, 'senior' => $senior] as $category => $price) {
                    Tariff::query()->updateOrCreate(
                        ['venue_id' => $venue->id, 'category' => $category, 'nationality' => $nationality],
                        ['price_inr' => $price],
                    );
                }
            }
        }
    }
}
