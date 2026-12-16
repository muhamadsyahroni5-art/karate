<?php

namespace Database\Factories;

use App\Models\Athlete;
use App\Models\CoachNote;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CoachNote>
 */
class CoachNoteFactory extends Factory
{
    public function definition(): array
    {
        return [
            'athlete_id' => Athlete::factory(),
            'author_id' => User::factory(),
            'training_session_id' => null,
            'body' => fake()->paragraph(),
            'is_shared' => false,
            'video_url' => null,
            'video_timestamp' => null,
        ];
    }

    public function shared(): static
    {
        return $this->state(fn () => ['is_shared' => true]);
    }
}
