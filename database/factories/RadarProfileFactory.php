<?php

namespace Database\Factories;

use App\Enums\Discipline;
use App\Models\Dojo;
use App\Models\RadarProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RadarProfile>
 */
class RadarProfileFactory extends Factory
{
    public function definition(): array
    {
        return [
            'dojo_id' => Dojo::factory(),
            'name' => 'Profil '.fake()->unique()->word(),
            'discipline' => Discipline::Both->value,
            'is_default' => false,
        ];
    }
}
