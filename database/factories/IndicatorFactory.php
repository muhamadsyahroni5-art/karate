<?php

namespace Database\Factories;

use App\Enums\DisciplineScope;
use App\Enums\IndicatorDirection;
use App\Enums\InputType;
use App\Models\Indicator;
use App\Models\IndicatorCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Indicator>
 */
class IndicatorFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->word();

        return [
            'category_id' => IndicatorCategory::factory(),
            'code' => Str::slug($name).'_'.fake()->unique()->numberBetween(1, 9999),
            'name' => ucfirst($name),
            'unit' => 'skor',
            'guidance' => fake()->sentence(),
            'direction' => IndicatorDirection::HigherIsBetter->value,
            'input_type' => InputType::Measured->value,
            'discipline_scope' => DisciplineScope::All->value,
            'default_weight' => 1.00,
            'is_active' => true,
        ];
    }
}
