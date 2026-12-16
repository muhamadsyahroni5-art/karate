<?php

namespace App\Policies;

use App\Models\Assessment;
use App\Models\Athlete;
use App\Models\User;

class AssessmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isStaff();
    }

    public function view(User $user, Assessment $assessment): bool
    {
        $athlete = $assessment->athlete;

        if (! $athlete) {
            return false;
        }

        if ($user->isStaff()) {
            return $this->staffCanManageAthlete($user, $athlete);
        }

        if ($assessment->isFinal()) {
            return app(AthletePolicy::class)->accessible($user, $athlete);
        }

        return false;
    }

    public function create(User $user, Athlete $athlete): bool
    {
        return $this->staffCanManageAthlete($user, $athlete);
    }

    public function update(User $user, Assessment $assessment): bool
    {
        $athlete = $assessment->athlete;

        if (! $athlete) {
            return false;
        }

        if ($assessment->isFinal()) {
            return $user->isAdmin() && ($user->dojo_id === null || $user->dojo_id === $athlete->dojo_id);
        }

        return $this->staffCanManageAthlete($user, $athlete);
    }

    public function delete(User $user, Assessment $assessment): bool
    {
        $athlete = $assessment->athlete;

        return $athlete !== null
            && $user->isAdmin()
            && ($user->dojo_id === null || $user->dojo_id === $athlete->dojo_id);
    }

    private function staffCanManageAthlete(User $user, Athlete $athlete): bool
    {
        if ($user->isAdmin()) {
            return $user->dojo_id === null || $user->dojo_id === $athlete->dojo_id;
        }

        return $user->isCoach() && $athlete->coach_id === $user->id;
    }
}
