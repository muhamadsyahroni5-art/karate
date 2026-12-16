<?php

namespace Database\Factories;

use App\Models\Indicator;
use App\Models\IndicatorNorm;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<IndicatorNorm>
 */
class IndicatorNormFactory extends Factory
{
    public function definition(): array
    {
        return [
            'indicator_id' => Indicator::factory(),
            'gender' => 'ALL',
            'age_min' => 0,
            'age_max' => 99,
            'weight_class' => null,
            'worst_value' => 0,
            'best_value' => 100,
        ];
    }
}
