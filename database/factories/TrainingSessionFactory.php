<?php

namespace Database\Factories;

use App\Models\Dojo;
use App\Models\TrainingSession;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TrainingSession>
 */
class TrainingSessionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'dojo_id' => Dojo::factory(),
            'coach_id' => User::factory(),
            'session_date' => now()->toDateString(),
            'session_type' => fake()->randomElement(array_keys(config('karate.session_types'))),
            'duration_min' => 90,
            'notes' => fake()->optional()->sentence(),
        ];
    }
}
