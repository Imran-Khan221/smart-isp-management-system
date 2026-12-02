<?php

namespace Database\Factories;

use App\Models\Pop;
use App\Models\Server;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Server>
 */
class ServerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'pop_id' => Pop::factory(),
            'name' => 'MikroTik-'.strtoupper(fake()->unique()->bothify('CCR-###')),
            'host' => fake()->ipv4(),
            'api_port' => 8728,
            'username_encrypted' => 'api_'.fake()->userName(),
            'password_encrypted' => 'SecretRouter#123',
            'routeros_version' => 'v7.14',
            'timeout_seconds' => 5,
            'mode' => 'demo',
            'is_enabled' => true,
            'connection_status' => 'demo',
        ];
    }
}
