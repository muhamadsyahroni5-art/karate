<?php

namespace Database\Factories;

use App\Models\Athlete;
use App\Models\WellnessLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WellnessLog>
 */
class WellnessLogFactory extends Factory
{
    public function definition(): array
    {
        return [
            'athlete_id' => Athlete::factory(),
            'log_date' => now()->toDateString(),
            'sleep_hours' => fake()->randomFloat(1, 5, 9),
            'sleep_quality' => fake()->numberBetween(2, 5),
            'fatigue' => fake()->numberBetween(2, 8),
            'notes' => fake()->optional()->sentence(),
        ];
    }
}
