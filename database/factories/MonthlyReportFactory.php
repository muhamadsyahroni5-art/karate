<?php

namespace Database\Factories;

use App\Models\Athlete;
use App\Models\MonthlyReport;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MonthlyReport>
 */
class MonthlyReportFactory extends Factory
{
    public function definition(): array
    {
        $period = now()->startOfMonth();

        return [
            'athlete_id' => Athlete::factory(),
            'period' => $period->toDateString(),
            'file_path' => 'reports/demo.pdf',
            'generated_at' => now(),
        ];
    }
}
