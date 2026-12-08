<?php

namespace Database\Seeders;

use App\Models\Gate;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Database\Seeder;

/** Demo staff accounts shown on the staff sign-in page in development. */
class StaffSeeder extends Seeder
{
    public function run(): void
    {
        $gate = Gate::query()->updateOrCreate(['code' => 'GATE-VL1W'], ['name' => 'Main gate']);

        User::query()->updateOrCreate(['email' => 'super@museum.local'], [
            'name' => 'Museum Super Admin', 'password' => 'Super@123', 'role' => 'superadmin', 'is_active' => true,
        ]);

        User::query()->updateOrCreate(['email' => 'scanner@museum.local'], [
            'name' => 'Gate Scanner · Library', 'password' => 'Scan@123', 'role' => 'scanner', 'gate_id' => $gate->id, 'is_active' => true,
        ]);

        $submarine = User::query()->updateOrCreate(['email' => 'submarine.gate@museum.local'], [
            'name' => 'Gate Scanner · Submarine', 'password' => 'Scan@123', 'role' => 'scanner', 'gate_id' => $gate->id, 'is_active' => true,
        ]);
        $submarine->venues()->sync(Venue::query()->where('slug', 'submarine')->pluck('id'));
    }
}
