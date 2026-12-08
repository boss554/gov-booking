<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            GeoSeeder::class,
            VenueSeeder::class,
            TariffSeeder::class,
            SettingSeeder::class,
            StaffSeeder::class,
            FaqSeeder::class,
        ]);

        if (config('museum.seed_demo_data')) {
            $this->call(DemoDataSeeder::class);
        }
    }
}
