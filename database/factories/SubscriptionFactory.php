<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\Package;
use App\Models\Subscription;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Subscription>
 */
class SubscriptionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'package_id' => Package::factory(),
            'start_date' => now()->toDateString(),
            'expiry_date' => now()->addDays(30)->toDateString(),
            'billing_cycle' => 'monthly',
            'agreed_price' => 800,
            'status' => 'active',
            'auto_renew' => true,
        ];
    }
}
