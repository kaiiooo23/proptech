<?php

namespace Database\Factories;

use App\Models\Invoice;
use App\Models\Tenancy;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenancy_id' => Tenancy::factory(),
            'period_month' => now()->startOfMonth()->toDateString(),
            'room_fee' => 1500000,
            'utility_fee' => 0,
            'due_date' => now()->startOfMonth()->addDays(4)->toDateString(),
            'status' => 'unpaid',
            'paid_at' => null,
            'payment_method' => null,
        ];
    }
}
