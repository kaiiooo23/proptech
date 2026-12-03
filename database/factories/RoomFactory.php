<?php

namespace Database\Factories;

use App\Models\Property;
use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Room>
 */
class RoomFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'property_id' => Property::factory(),
            'room_number' => fake()->unique()->bothify('##-##'),
            'type' => fake()->randomElement(['Standard', 'Deluxe', 'Suite']),
            'monthly_price' => fake()->numberBetween(500000, 5000000),
            'status' => 'available',
        ];
    }
}
