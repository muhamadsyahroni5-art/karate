<?php

namespace App\Policies;

use App\Models\Athlete;
use App\Models\User;
use App\Models\WellnessLog;
use Illuminate\Support\Facades\Gate;

class WellnessLogPolicy
{
    public function create(User $user, Athlete $athlete): bool
    {
        return $user->isAthlete() && $athlete->user_id === $user->id;
    }

    public function view(User $user, WellnessLog $log): bool
    {
        $athlete = $log->athlete;

        if (! $athlete) {
            return false;
        }

        if ($user->isAthlete() && $athlete->user_id === $user->id) {
            return true;
        }

        if ($user->isStaff()) {
            return Gate::forUser($user)->allows('update', $athlete) || ($user->isAdmin() && ($user->dojo_id === null || $user->dojo_id === $athlete->dojo_id));
        }

        return $user->isParent() && Gate::forUser($user)->allows('view', $athlete);
    }

    public function update(User $user, WellnessLog $log): bool
    {
        $athlete = $log->athlete;

        return $athlete !== null && $user->isAthlete() && $athlete->user_id === $user->id;
    }

    public function delete(User $user, WellnessLog $log): bool
    {
        return $this->update($user, $log);
    }
}
