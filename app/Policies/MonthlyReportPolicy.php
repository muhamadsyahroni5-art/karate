<?php

namespace App\Policies;

use App\Models\Athlete;
use App\Models\MonthlyReport;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class MonthlyReportPolicy
{
    public function view(User $user, MonthlyReport $report): bool
    {
        $athlete = $report->athlete;

        return $athlete !== null && Gate::forUser($user)->allows('view', $athlete);
    }

    public function generate(User $user, Athlete $athlete): bool
    {
        return Gate::forUser($user)->allows('view', $athlete);
    }
}
