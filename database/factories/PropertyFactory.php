<?php

namespace Database\Factories;

use App\Models\Property;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Property>
 */
class PropertyFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'owner_id' => User::factory()->state(['role' => 'owner']),
            'name' => fake()->company().' Kost',
            'address' => fake()->address(),
            'description' => fake()->optional()->sentence(),
            'phone' => fake()->phoneNumber(),
        ];
    }
}
