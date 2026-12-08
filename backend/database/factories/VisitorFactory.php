<?php

namespace Database\Factories;

use App\Models\Visitor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Visitor>
 */
class VisitorFactory extends Factory
{
    public function definition(): array
    {
        return [
            'mobile' => '+919'.fake()->unique()->numerify('#########'),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'default_nationality' => 'indian',
        ];
    }
}
