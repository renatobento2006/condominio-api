<?php

namespace App\Policies;

use App\Models\Assembly;
use App\Models\User;
use App\Models\Apartment; // Não te esqueças de importar o Apartamento!

class AssemblyPolicy
{
    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determina se o utilizador pode votar nesta assembleia com um determinado apartamento.
     */
    public function vote(User $user, Assembly $assembly, Apartment $apartment): bool
    {
        return $user->isAdmin() || $user->id === $apartment->user_id;
    }

    public function viewResults(User $user, Assembly $assembly): bool
    {
        return true;
    }
}