<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdministrateur();
    }

    public function view(User $user, User $model): bool
    {
        return $user->isAdministrateur() || $user->is($model);
    }

    public function create(User $user): bool
    {
        return $user->isAdministrateur();
    }

    public function update(User $user, User $model): bool
    {
        return $user->isAdministrateur() || $user->is($model);
    }

    public function delete(User $user, User $model): bool
    {
        return $user->isAdministrateur() && ! $user->is($model);
    }
}
