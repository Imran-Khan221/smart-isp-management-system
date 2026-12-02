<?php

namespace Database\Factories;

use App\Models\Package;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Package>
 */
class PackageFactory extends Factory
{
    public function definition(): array
    {
        $speed = fake()->randomElement([15, 25, 40, 60, 100]);

        return [
            'code' => 'PKG-'.strtoupper(fake()->unique()->bothify('??-###')),
            'name' => fake()->unique()->words(2, true)." {$speed} Mbps",
            'download_speed_mbps' => $speed,
            'upload_speed_mbps' => $speed,
            'monthly_price' => $speed * 25,
            'installation_fee' => 500,
            'validity_days' => 30,
            'mikrotik_profile' => "{$speed}M-Profile",
            'description' => 'High-speed fiber broadband package.',
            'status' => 'active',
        ];
    }
}
