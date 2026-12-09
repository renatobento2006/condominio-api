<?php

namespace App\Policies;

use App\Models\Apartment;
use App\Models\User;

class ApartmentPolicy
{
    public function view(User $user, Apartment $apartment): bool
    {
        return $user->isAdmin() || $apartment->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }
}
