<?php

namespace Database\Factories;

use App\Enums\AlertSeverity;
use App\Enums\AlertType;
use App\Models\Alert;
use App\Models\Athlete;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Alert>
 */
class AlertFactory extends Factory
{
    public function definition(): array
    {
        return [
            'athlete_id' => Athlete::factory(),
            'type' => AlertType::MissingAssessment->value,
            'severity' => AlertSeverity::Info->value,
            'message' => fake()->sentence(),
            'context' => ['key' => 'test-'.fake()->uuid()],
            'read_at' => null,
            'created_at' => now(),
        ];
    }
}
