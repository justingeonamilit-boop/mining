<?php

namespace Database\Factories;

use App\Models\SubscriptionPlan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SubscriptionPlan>
 */
class SubscriptionPlanFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->word(),
            'billing_interval' => 'monthly',
            'price' => fake()->randomFloat(2, 0, 999),
            'user_limit' => fake()->numberBetween(5, 500),
            'is_active' => true,
            'description' => fake()->sentence(),
        ];
    }
}
