<?php

namespace Database\Factories;

use App\Enums\AssessmentStatus;
use App\Models\Assessment;
use App\Models\Athlete;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Assessment>
 */
class AssessmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'athlete_id' => Athlete::factory(),
            'assessed_by' => User::factory(),
            'period' => now()->startOfMonth()->toDateString(),
            'phase' => null,
            'status' => AssessmentStatus::Draft->value,
            'overall_score' => null,
            'notes' => null,
        ];
    }

    public function final(): static
    {
        return $this->state(fn () => [
            'status' => AssessmentStatus::Final->value,
            'overall_score' => fake()->randomFloat(2, 50, 95),
        ]);
    }
}
