<?php

namespace Database\Factories;

use App\Models\ProgrammeFamily;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProgrammeFamily>
 */
class ProgrammeFamilyFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(2, true),
            'code' => fake()->unique()->bothify('FAM-###'),
            'application_fee' => '5000.00',
            'fee_currency' => 'NGN',
            'status' => 'active',
        ];
    }
}
