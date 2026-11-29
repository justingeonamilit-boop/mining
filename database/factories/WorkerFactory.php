<?php

namespace Database\Factories;

use App\Models\Worker;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Worker>
 */
class WorkerFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'employee_id' => (string) $this->faker->unique()->numberBetween(1000, 9999),
            'name' => $this->faker->name(),
            'department' => $this->faker->randomElement([
                'Mining Operations',
                'Ore Processing',
                'Equipment Maintenance',
                'Safety and Compliance',
            ]),
            'location' => $this->faker->randomElement([
                'Pit A',
                'Pit B',
                'Pit C',
                'Processing Plant',
                'Main Office',
            ]),
            'birthdate' => $this->faker->dateTimeBetween('-60 years', '-18 years')->format('Y-m-d'),
            'status' => 'active',
            'base_salary' => $this->faker->randomFloat(2, 20000, 45000),
            'deductions' => $this->faker->randomFloat(2, 0, 5000),
        ];
    }
}
