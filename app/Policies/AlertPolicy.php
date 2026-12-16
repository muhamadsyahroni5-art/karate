<?php

namespace App\Policies;

use App\Models\Alert;
use App\Models\User;

class AlertPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isStaff();
    }

    public function update(User $user, Alert $alert): bool
    {
        if (! $user->isStaff()) {
            return false;
        }

        $athlete = $alert->athlete;

        if (! $athlete) {
            return false;
        }

        if ($user->isAdmin()) {
            return $user->dojo_id === null || $user->dojo_id === $athlete->dojo_id;
        }

        return $user->isCoach() && $athlete->coach_id === $user->id;
    }

    public function view(User $user, Alert $alert): bool
    {
        return $this->update($user, $alert);
    }
}
