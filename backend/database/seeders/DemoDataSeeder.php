<?php

namespace Database\Seeders;

use App\Models\Country;
use App\Models\State;
use App\Models\Visitor;
use App\Services\BookingService;
use App\Support\Museum;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Bus;

/** Sample visitors and bookings so the admin screens have data (SEED_DEMO_DATA=true). */
class DemoDataSeeder extends Seeder
{
    public function run(BookingService $bookings): void
    {
        if (Visitor::query()->exists()) {
            return;
        }

        Bus::fake(); // no confirmation e-mails/SMS for demo data

        $india = Country::query()->where('iso2', 'IN')->firstOrFail();
        $state = fn (string $country, string $name) => State::query()->whereHas('country', fn ($q) => $q->where('iso2', $country))->where('name', $name)->value('id');

        $people = [
            ['+919876500001', 'Arjun Mehta', 'arjun.mehta@example.com', $india->id, $state('IN', 'Maharashtra'), 'Mumbai', 'indian'],
            ['+919001122334', 'Kenji Tanaka', 'kenji@example.com', Country::where('iso2', 'JP')->value('id'), $state('JP', 'Tokyo'), 'Tokyo', 'foreign'],
            ['+917412589630', 'Emily Carter', 'emily@example.com', Country::where('iso2', 'GB')->value('id'), $state('GB', 'England'), 'London', 'foreign'],
            ['+919812345678', 'Rahul Verma', 'rahul@example.com', $india->id, $state('IN', 'Delhi'), 'New Delhi', 'indian'],
            ['+919876543210', 'Ananya Sharma', 'ananya@example.com', $india->id, $state('IN', 'Maharashtra'), 'Mumbai', 'indian'],
        ];

        $next = function (int $days) {
            $day = Museum::today()->addDays($days);
            while ($day->isoWeekday() === 1) {
                $day->addDay();
            }

            return $day->toDateString();
        };

        foreach ($people as $i => [$mobile, $name, $email, $countryId, $stateId, $city, $nationality]) {
            $visitor = Visitor::create(['mobile' => $mobile]);
            $first = explode(' ', $name)[0];

            $bookings->create($visitor, [
                'visit_date' => $next(1 + $i * 3),
                'venues' => array_slice(['library', 'submarine', 'lightshow'], 0, 1 + $i % 3),
                'visitors' => [
                    ['name' => $name, 'category' => 'adult', 'nationality' => $nationality],
                    ['name' => "{$first} Guest", 'category' => $i % 2 ? 'child' : 'senior', 'nationality' => $nationality],
                ],
                'contact' => ['name' => $name, 'email' => $email, 'country_id' => $countryId, 'state_id' => $stateId, 'city_name' => $city],
            ]);
        }
    }
}
