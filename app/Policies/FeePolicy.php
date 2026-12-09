<?php

namespace App\Policies;

use App\Models\Fee;
use App\Models\User;

class FeePolicy
{
    public function view(User $user, Fee $fee): bool
    {
        return $user->isAdmin() || $fee->apartment->user_id === $user->id;
    }

    public function pay(User $user, Fee $fee): bool
    {
        return $user->isAdmin() || $fee->apartment->user_id === $user->id;
    }
}
