<?php

namespace Database\Factories;

use App\Enums\AthleteStatus;
use App\Enums\Discipline;
use App\Enums\Gender;
use App\Models\Athlete;
use App\Models\Dojo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Athlete>
 */
class AthleteFactory extends Factory
{
    public function definition(): array
    {
        $gender = fake()->randomElement(Gender::cases());

        return [
            'dojo_id' => Dojo::factory(),
            'user_id' => null,
            'coach_id' => null,
            'full_name' => $gender === Gender::Male ? fake()->name('male') : fake()->name('female'),
            'birth_date' => fake()->dateTimeBetween('-24 years', '-12 years')->format('Y-m-d'),
            'gender' => $gender->value,
            'weight_kg' => fake()->randomFloat(2, 38, 78),
            'belt_rank' => fake()->randomElement(['Putih', 'Kuning', 'Hijau', 'Biru', 'Cokelat', 'Hitam']),
            'discipline' => fake()->randomElement(Discipline::cases())->value,
            'status' => AthleteStatus::Active->value,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['status' => AthleteStatus::Inactive->value]);
    }

    public function injured(): static
    {
        return $this->state(fn () => ['status' => AthleteStatus::Injured->value]);
    }
}
