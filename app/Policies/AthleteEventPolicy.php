<?php

namespace App\Policies;

use App\Models\Athlete;
use App\Models\AthleteEvent;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class AthleteEventPolicy
{
    public function view(User $user, AthleteEvent $event): bool
    {
        $athlete = $event->athlete;

        return $athlete !== null && Gate::forUser($user)->allows('view', $athlete);
    }

    public function create(User $user, Athlete $athlete): bool
    {
        return Gate::forUser($user)->allows('update', $athlete);
    }

    public function update(User $user, AthleteEvent $event): bool
    {
        $athlete = $event->athlete;

        return $athlete !== null && Gate::forUser($user)->allows('update', $athlete);
    }

    public function delete(User $user, AthleteEvent $event): bool
    {
        return $this->update($user, $event);
    }
}
