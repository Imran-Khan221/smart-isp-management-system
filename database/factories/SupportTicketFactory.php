<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\SupportCategory;
use App\Models\SupportTicket;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SupportTicket>
 */
class SupportTicketFactory extends Factory
{
    public function definition(): array
    {
        return [
            'ticket_number' => 'TKT-'.now()->format('Y').'-'.fake()->unique()->numberBetween(100, 9999),
            'client_id' => Client::factory(),
            'category_id' => SupportCategory::factory(),
            'subject' => fake()->sentence(5),
            'description' => fake()->paragraph(),
            'priority' => fake()->randomElement(['low', 'medium', 'high', 'urgent']),
            'status' => 'open',
        ];
    }
}
