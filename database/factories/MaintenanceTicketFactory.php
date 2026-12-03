<?php

namespace Database\Factories;

use App\Models\MaintenanceTicket;
use App\Models\Tenancy;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MaintenanceTicket>
 */
class MaintenanceTicketFactory extends Factory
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
            'description' => fake()->paragraph(),
            'photo_path' => null,
            'technician_category' => fake()->randomElement(['plumbing', 'electrical', 'general']),
            'urgency_level' => 'normal',
            'ai_reply' => null,
            'status' => 'open',
            'resolved_at' => null,
        ];
    }
}
