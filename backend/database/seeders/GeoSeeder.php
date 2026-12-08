<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Countries and states from the open dr5hn/countries-states-cities-database (ODbL),
 * trimmed to the columns we use and bundled in database/data.
 */
class GeoSeeder extends Seeder
{
    public function run(): void
    {
        if (DB::table('countries')->exists()) {
            return;
        }

        $countries = json_decode(file_get_contents(database_path('data/countries.json')), true);
        $states = json_decode(file_get_contents(database_path('data/states.json')), true);

        foreach (array_chunk($countries, 500) as $chunk) {
            DB::table('countries')->insert($chunk);
        }

        foreach (array_chunk($states, 1000) as $chunk) {
            DB::table('states')->insert($chunk);
        }
    }
}
