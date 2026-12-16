<?php

namespace App\Policies;

use App\Models\Athlete;
use App\Models\User;

class AthletePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isStaff();
    }

    public function view(User $user, Athlete $athlete): bool
    {
        return $this->accessible($user, $athlete);
    }

    public function create(User $user): bool
    {
        return $user->isStaff();
    }

    public function update(User $user, Athlete $athlete): bool
    {
        if ($user->isAdmin()) {
            return $this->sameDojo($user, $athlete);
        }

        return $user->isCoach() && $athlete->coach_id === $user->id;
    }

    public function delete(User $user, Athlete $athlete): bool
    {
        if ($user->isAdmin()) {
            return $this->sameDojo($user, $athlete);
        }

        return $user->isCoach() && $athlete->coach_id === $user->id;
    }

    public function restore(User $user, Athlete $athlete): bool
    {
        return $user->isAdmin() && $this->sameDojo($user, $athlete);
    }

    public function consent(User $user, Athlete $athlete): bool
    {
        return $user->isParent()
            && $athlete->isMinor()
            && $athlete->isGuardian($user);
    }

    public function accessible(User $user, Athlete $athlete): bool
    {
        if ($user->isAdmin()) {
            return $this->sameDojo($user, $athlete);
        }

        if ($user->isCoach()) {
            return $athlete->coach_id === $user->id;
        }

        if ($user->isAthlete()) {
            return $athlete->user_id === $user->id;
        }

        if ($user->isParent()) {
            return $athlete->isGuardian($user);
        }

        return false;
    }

    private function sameDojo(User $user, Athlete $athlete): bool
    {
        return $user->dojo_id === null || $athlete->dojo_id === $user->dojo_id;
    }
}
