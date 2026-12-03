<?php

namespace Database\Factories;

use App\Models\LeaseAgreement;
use App\Models\Tenancy;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LeaseAgreement>
 */
class LeaseAgreementFactory extends Factory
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
            'rules_json' => ['no_smoking' => true, 'quiet_hours' => '22:00-06:00'],
            'generated_clause' => null,
            'file_path' => null,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addYear()->toDateString(),
            'status' => 'draft',
        ];
    }
}
