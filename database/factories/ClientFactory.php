<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\Package;
use App\Models\Pop;
use App\Models\Server;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Client>
 */
class ClientFactory extends Factory
{
    public function definition(): array
    {
        $cid = 'ISP-'.fake()->unique()->numberBetween(2000, 99999);

        return [
            'pop_id' => Pop::factory(),
            'package_id' => Package::factory(),
            'server_id' => Server::factory(),
            'customer_id' => $cid,
            'name' => fake()->name(),
            'phone' => '018'.fake()->numerify('########'),
            'email' => fake()->unique()->safeEmail(),
            'address' => fake()->streetAddress(),
            'area' => fake()->randomElement(['Mirpur', 'Uttara', 'Dhanmondi', 'Banani']),
            'connection_type' => 'PPPoE',
            'pppoe_username' => strtolower(str_replace('-', '', $cid)).'_pppoe',
            'pppoe_password_encrypted' => 'PppPass#123',
            'installation_date' => now()->toDateString(),
            'subscription_start_date' => now()->toDateString(),
            'monthly_fee' => 800,
            'is_waiver' => false,
            'status' => 'active',
        ];
    }
}
