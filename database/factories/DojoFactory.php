<?php

namespace Database\Factories;

use App\Models\Dojo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Dojo>
 */
class DojoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Dojo '.fake()->unique()->city(),
            'city' => fake()->city(),
        ];
    }
}
