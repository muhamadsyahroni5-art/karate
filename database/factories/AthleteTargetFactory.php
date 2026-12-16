<?php

namespace Database\Factories;

use App\Models\Athlete;
use App\Models\AthleteTarget;
use App\Models\Indicator;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AthleteTarget>
 */
class AthleteTargetFactory extends Factory
{
    public function definition(): array
    {
        return [
            'athlete_id' => Athlete::factory(),
            'indicator_id' => Indicator::factory(),
            'valid_from' => now()->startOfMonth()->toDateString(),
            'valid_until' => null,
            'target_score' => 80,
        ];
    }
}
