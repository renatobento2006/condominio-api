<?php

namespace App\Policies;

use App\Models\Incident;
use App\Models\User;

class IncidentPolicy
{
    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, Incident $incident): bool
    {
        return $user->isAdmin() || $incident->apartment->user_id === $user->id;
    }
}
