<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\WorkTask;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkTask>
 */
class WorkTaskFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => fake()->sentence(4),
            'estimated_hours' => fake()->randomFloat(1, 0.5, 8),
            'economic_value' => fake()->numberBetween(0, 2000000),
            'priority' => fake()->randomElement(['low', 'medium', 'high']),
            'deadline_time' => fake()->optional()->time('H:i:s'),
            'status' => 'pending',
        ];
    }
}
