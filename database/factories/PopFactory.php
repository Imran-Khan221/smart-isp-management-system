<?php

namespace Database\Factories;

use App\Models\Pop;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Pop>
 */
class PopFactory extends Factory
{
    public function definition(): array
    {
        $area = fake()->randomElement(['Mirpur', 'Uttara', 'Dhanmondi', 'Banani', 'Mohammadpur']);

        return [
            'code' => 'POP-'.strtoupper(fake()->unique()->bothify('???-##')),
            'name' => $area.' Hub '.fake()->buildingNumber(),
            'area' => $area,
            'address' => fake()->streetAddress().', Dhaka',
            'contact_person' => fake()->name(),
            'phone' => '017'.fake()->numerify('########'),
            'upstream_provider' => fake()->randomElement(['Summit Communications', 'Fiber@Home', 'BTCL']),
            'capacity_gbps' => fake()->randomElement([10, 20, 40]),
            'status' => 'active',
        ];
    }
}
