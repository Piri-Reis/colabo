<?php

namespace App\Policies;

use App\Models\Laboratory;
use App\Models\User;

class LaboratoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdministrateur();
    }

    public function view(User $user, Laboratory $laboratory): bool
    {
        return $user->isAdministrateur();
    }

    public function create(User $user): bool
    {
        return $user->isAdministrateur();
    }

    public function update(User $user, Laboratory $laboratory): bool
    {
        return $user->isAdministrateur();
    }
}
