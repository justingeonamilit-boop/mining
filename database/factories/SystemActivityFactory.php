<?php

namespace Database\Factories;

use App\Models\Organization;
use App\Models\SystemActivity;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SystemActivity>
 */
class SystemActivityFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event' => fake()->sentence(3),
            'subject_type' => Organization::class,
            'subject_id' => fake()->numberBetween(1, 100),
            'properties' => [],
        ];
    }
}
