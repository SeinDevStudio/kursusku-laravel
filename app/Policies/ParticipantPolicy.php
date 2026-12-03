<?php

namespace App\Policies;

use App\Models\Participant;
use App\Models\User;

class ParticipantPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isStaff();
    }

    public function view(User $user, Participant $participant): bool
    {
        return $user->isStaff();
    }

    public function create(User $user): bool
    {
        return $user->isStaff();
    }

    public function update(User $user, Participant $participant): bool
    {
        return $user->isStaff();
    }

    public function delete(User $user, Participant $participant): bool
    {
        return $user->isAdmin();
    }
}
