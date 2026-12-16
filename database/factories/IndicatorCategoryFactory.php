<?php

namespace Database\Factories;

use App\Models\IndicatorCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<IndicatorCategory>
 */
class IndicatorCategoryFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->word();

        return [
            'code' => Str::slug($name).'-'.fake()->unique()->numberBetween(1, 9999),
            'name' => ucfirst($name),
            'sort_order' => fake()->numberBetween(1, 10),
        ];
    }
}
