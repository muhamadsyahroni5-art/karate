<?php

namespace Database\Factories;

use App\Enums\EventType;
use App\Models\Athlete;
use App\Models\AthleteEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AthleteEvent>
 */
class AthleteEventFactory extends Factory
{
    public function definition(): array
    {
        return [
            'athlete_id' => Athlete::factory(),
            'type' => EventType::Competition->value,
            'title' => fake()->sentence(3),
            'start_date' => now()->subDays(10)->toDateString(),
            'end_date' => null,
            'result' => null,
            'notes' => null,
        ];
    }
}
