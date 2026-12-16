<?php

namespace Database\Factories;

use App\Models\Athlete;
use App\Models\AthleteGuardian;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AthleteGuardian>
 */
class AthleteGuardianFactory extends Factory
{
    public function definition(): array
    {
        return [
            'athlete_id' => Athlete::factory(),
            'user_id' => User::factory(),
            'relationship' => 'Orang tua',
        ];
    }
}
