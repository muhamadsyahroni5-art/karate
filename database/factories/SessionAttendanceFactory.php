<?php

namespace Database\Factories;

use App\Enums\AttendanceStatus;
use App\Models\Athlete;
use App\Models\SessionAttendance;
use App\Models\TrainingSession;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SessionAttendance>
 */
class SessionAttendanceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'training_session_id' => TrainingSession::factory(),
            'athlete_id' => Athlete::factory(),
            'status' => AttendanceStatus::Present->value,
            'rpe' => null,
            'srpe_load' => null,
        ];
    }
}
