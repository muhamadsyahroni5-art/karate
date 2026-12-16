<?php

namespace App\Policies;

use App\Models\TrainingSession;
use App\Models\User;

class TrainingSessionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isStaff();
    }

    public function view(User $user, TrainingSession $session): bool
    {
        return $this->sameDojo($user, $session);
    }

    public function create(User $user): bool
    {
        return $user->isStaff();
    }

    public function update(User $user, TrainingSession $session): bool
    {
        return $this->sameDojo($user, $session);
    }

    public function delete(User $user, TrainingSession $session): bool
    {
        return $this->sameDojo($user, $session);
    }

    private function sameDojo(User $user, TrainingSession $session): bool
    {
        return $user->isStaff() && ($user->dojo_id === null || $user->dojo_id === $session->dojo_id);
    }
}
