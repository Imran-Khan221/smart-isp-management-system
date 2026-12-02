<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\Invoice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
{
    public function definition(): array
    {
        $month = now()->format('Y-m');

        return [
            'invoice_number' => 'INV-'.str_replace('-', '', $month).'-'.fake()->unique()->numberBetween(1000, 9999),
            'client_id' => Client::factory(),
            'billing_month' => $month,
            'billing_period_start' => now()->startOfMonth()->toDateString(),
            'billing_period_end' => now()->endOfMonth()->toDateString(),
            'invoice_date' => now()->toDateString(),
            'due_date' => now()->addDays(10)->toDateString(),
            'subtotal' => 800,
            'discount' => 0,
            'total_amount' => 800,
            'paid_amount' => 0,
            'due_amount' => 800,
            'status' => 'unpaid',
        ];
    }
}
