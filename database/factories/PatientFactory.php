<?php

namespace Database\Factories;

use App\Models\Patient;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Patient>
 */
class PatientFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'patient_code' => 'PAT-'.fake()->unique()->numerify('######'),
            'full_name' => fake()->name(),
            'phone' => fake()->optional()->phoneNumber(),
            'gender' => fake()->randomElement(['male', 'female']),
            'age_years' => fake()->numberBetween(1, 100),
            'age_months' => null,
            'date_of_birth' => null,
            'address' => fake()->optional()->address(),
            'notes' => null,
        ];
    }
}
