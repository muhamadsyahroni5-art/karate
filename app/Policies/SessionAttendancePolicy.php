<?php

namespace App\Policies;

use App\Models\SessionAttendance;
use App\Models\User;

class SessionAttendancePolicy
{
    public function manage(User $user, SessionAttendance $attendance): bool
    {
        $session = $attendance->session;

        return $session !== null
            && $user->isStaff()
            && ($user->dojo_id === null || $user->dojo_id === $session->dojo_id);
    }

    public function updateRpe(User $user, SessionAttendance $attendance): bool
    {
        if ($this->manage($user, $attendance)) {
            return true;
        }

        $athlete = $attendance->athlete;

        return $user->isAthlete() && $athlete !== null && $athlete->user_id === $user->id;
    }
}
