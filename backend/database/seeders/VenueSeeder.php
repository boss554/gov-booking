<?php

namespace Database\Seeders;

use App\Models\Venue;
use Illuminate\Database\Seeder;

class VenueSeeder extends Seeder
{
    public function run(): void
    {
        $venues = [
            [
                'slug' => 'garden', 'short_name' => 'Garden', 'icon' => 'map-pin', 'theme' => 'slate', 'name' => 'Garden & Campus Pass', 'subtitle' => 'Included with every booking',
                'description' => 'Admission to the outer garden, the anchor plaza and the open-air exhibits.',
                'duration_minutes' => null, 'entry_rule' => 'always_open', 'is_included' => true, 'daily_capacity' => null, 'sort_order' => 0,
                'highlights' => [], 'rooms' => [],
            ],
            [
                'slug' => 'library', 'short_name' => 'Library', 'icon' => 'book-open', 'theme' => 'gold', 'name' => 'Heritage Library', 'subtitle' => 'Six chambers of maritime memory',
                'description' => 'A guided sequence of six reading chambers holding charts, logbooks and rare manuscripts. Each chamber may be entered once per ticket.',
                'duration_minutes' => 90, 'entry_rule' => 'rooms', 'is_included' => false, 'daily_capacity' => 400, 'sort_order' => 1,
                'highlights' => [],
                'rooms' => [
                    'Charts & cartography of the western coast',
                    "Ships' logs, 1680 to 1820",
                    'The monsoon trade manuscripts',
                    'Naval architecture drawings',
                    'Lighthouse and signal records',
                    'The conservation studio, viewable through glass',
                ],
            ],
            [
                'slug' => 'submarine', 'short_name' => 'Submarine', 'icon' => 'anchor', 'theme' => 'teal', 'name' => 'Submarine Walkthrough', 'subtitle' => 'Step inside a decommissioned vessel',
                'description' => 'Walk the length of a real decommissioned submarine, from torpedo bay to control room. Single entry and exit.',
                'duration_minutes' => 45, 'entry_rule' => 'single', 'is_included' => false, 'daily_capacity' => 600, 'sort_order' => 2,
                'highlights' => [
                    'Torpedo bay with original loading gear',
                    "Crew quarters, galley and the officers' wardroom",
                    'Control room with periscope you can look through',
                    'Engine room walkthrough with narrated audio',
                ],
                'rooms' => [],
            ],
            [
                'slug' => 'lightshow', 'short_name' => 'Light show', 'icon' => 'sparkles', 'theme' => 'violet', 'name' => 'Light & Sound Show', 'subtitle' => 'The harbour story, in light',
                'description' => 'A 35 minute projection-mapped narration of the harbour across four centuries. Single entry and exit.',
                'duration_minutes' => 35, 'entry_rule' => 'single', 'is_included' => false, 'daily_capacity' => 300, 'sort_order' => 3,
                'highlights' => [
                    'Projection-mapped across the original dry-dock wall',
                    'Four acts covering 1650 to the present day',
                    'Seating for 240, wheelchair spaces at the front',
                    'Narration in English and Marathi on alternate shows',
                ],
                'rooms' => [],
            ],
        ];

        foreach ($venues as $data) {
            $venue = Venue::query()->updateOrCreate(['slug' => $data['slug']], collect($data)->except(['highlights', 'rooms'])->all() + ['is_bookable' => true]);

            foreach ($data['rooms'] as $i => $name) {
                $venue->rooms()->updateOrCreate(['number' => $i + 1], ['name' => $name]);
            }

            $venue->highlights()->delete();
            foreach ($data['highlights'] as $i => $text) {
                $venue->highlights()->create(['text' => $text, 'sort_order' => $i]);
            }
        }
    }
}
