<?php

namespace App\Policies;

use App\Models\Athlete;
use App\Models\CoachNote;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class CoachNotePolicy
{
    public function view(User $user, CoachNote $note): bool
    {
        $athlete = $note->athlete;

        if (! $athlete) {
            return false;
        }

        if ($user->isStaff()) {
            return Gate::forUser($user)->allows('update', $athlete);
        }

        return $note->is_shared && Gate::forUser($user)->allows('view', $athlete);
    }

    public function create(User $user, Athlete $athlete): bool
    {
        return Gate::forUser($user)->allows('update', $athlete);
    }

    public function update(User $user, CoachNote $note): bool
    {
        $athlete = $note->athlete;

        if (! $athlete) {
            return false;
        }

        if ($user->isAdmin()) {
            return $user->dojo_id === null || $user->dojo_id === $athlete->dojo_id;
        }

        return $user->isCoach() && $note->author_id === $user->id && $athlete->coach_id === $user->id;
    }

    public function delete(User $user, CoachNote $note): bool
    {
        return $this->update($user, $note);
    }
}
