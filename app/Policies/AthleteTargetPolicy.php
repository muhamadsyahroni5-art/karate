<?php

namespace App\Policies;

use App\Models\Athlete;
use App\Models\AthleteTarget;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class AthleteTargetPolicy
{
    public function create(User $user, Athlete $athlete): bool
    {
        return Gate::forUser($user)->allows('update', $athlete);
    }

    public function update(User $user, AthleteTarget $target): bool
    {
        $athlete = $target->athlete;

        return $athlete !== null && Gate::forUser($user)->allows('update', $athlete);
    }

    public function delete(User $user, AthleteTarget $target): bool
    {
        return $this->update($user, $target);
    }
}
