<?php

namespace App\Policies;

use App\Models\Employee;
use App\Models\User;

class EmployeePolicy
{
    /**
     * Accès à la liste. Un employé simple n'y accède pas : il consulte
     * uniquement sa propre fiche via view().
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdministrateur() || $user->isResponsableLaboratoire();
    }

    public function view(User $user, Employee $employee): bool
    {
        if ($user->isAdministrateur()) {
            return true;
        }

        if ($user->isResponsableLaboratoire()) {
            return $user->employee?->laboratory_id === $employee->laboratory_id;
        }

        if ($user->isEmploye()) {
            return $user->employee?->id === $employee->id;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->isAdministrateur() || $user->isResponsableLaboratoire();
    }

    public function update(User $user, Employee $employee): bool
    {
        if ($user->isAdministrateur()) {
            return true;
        }

        if ($user->isResponsableLaboratoire()) {
            return $user->employee?->laboratory_id === $employee->laboratory_id;
        }

        return false;
    }

    /**
     * Liaison d'un compte utilisateur + attribution du rôle : action
     * sensible réservée strictement à l'administrateur (règle 5).
     */
    public function linkUserAccount(User $user, Employee $employee): bool
    {
        return $user->isAdministrateur();
    }

    public function unlinkUserAccount(User $user, Employee $employee): bool
    {
        return $user->isAdministrateur();
    }
}
