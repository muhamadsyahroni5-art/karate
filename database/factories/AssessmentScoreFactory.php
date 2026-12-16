<?php

namespace Database\Factories;

use App\Models\Assessment;
use App\Models\AssessmentScore;
use App\Models\Indicator;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AssessmentScore>
 */
class AssessmentScoreFactory extends Factory
{
    public function definition(): array
    {
        return [
            'assessment_id' => Assessment::factory(),
            'indicator_id' => Indicator::factory(),
            'raw_value' => fake()->randomFloat(2, 1, 10),
            'normalized_score' => fake()->randomFloat(2, 40, 95),
            'norm_id' => null,
        ];
    }
}
