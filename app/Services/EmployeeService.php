<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\EmployeeAvailability;
use App\Models\Role;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Applique le scoping par laboratoire indépendamment des Policies : ces
 * garanties ne doivent jamais reposer uniquement sur l'autorisation Livewire
 * ou sur les filtres d'interface (règle 7).
 */
class EmployeeService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor): Employee
    {
        $data['laboratory_id'] = $this->resolveLaboratoryIdForCreation($data, $actor);

        return Employee::query()->create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Employee $employee, array $data, User $actor): Employee
    {
        $this->assertCanManage($employee, $actor);

        // Un responsable_laboratoire ne peut jamais déplacer un employé vers
        // un autre laboratoire, quel que soit le contenu soumis (règle 8).
        if (! $actor->isAdministrateur()) {
            $data['laboratory_id'] = $employee->laboratory_id;
        }

        $employee->update($data);

        return $employee->refresh();
    }

    public function deactivate(Employee $employee, User $actor): Employee
    {
        $this->assertCanManage($employee, $actor);

        $employee->update(['active' => false]);

        return $employee;
    }

    public function activate(Employee $employee, User $actor): Employee
    {
        $this->assertCanManage($employee, $actor);

        $employee->update(['active' => true]);

        return $employee;
    }

    /**
     * Lie un compte utilisateur existant à un employé et lui attribue un
     * rôle explicitement. Action strictement réservée à l'administrateur.
     */
    public function linkUserAccount(Employee $employee, User $userToLink, Role $role, User $actor): Employee
    {
        if (! $actor->isAdministrateur()) {
            throw new AuthorizationException(
                'Seul un administrateur peut lier un compte utilisateur et attribuer un rôle.'
            );
        }

        if ($employee->user_id !== null) {
            throw new RuntimeException('Cet employé est déjà lié à un compte utilisateur.');
        }

        if ($userToLink->employee()->exists()) {
            throw new RuntimeException('Ce compte utilisateur est déjà lié à un autre employé.');
        }

        return DB::transaction(function () use ($employee, $userToLink, $role) {
            $employee->user()->associate($userToLink);
            $employee->save();

            $userToLink->assignRole($role);

            return $employee->refresh();
        });
    }

    /**
     * Délie le compte utilisateur d'un employé. Le rôle du compte n'est pas
     * modifié : seule l'association employé/compte est retirée.
     */
    public function unlinkUserAccount(Employee $employee, User $actor): Employee
    {
        if (! $actor->isAdministrateur()) {
            throw new AuthorizationException('Seul un administrateur peut délier un compte utilisateur.');
        }

        $employee->user()->dissociate();
        $employee->save();

        return $employee;
    }

    /**
     * Attribue (ou met à jour, une seule ligne par paire employé/compétence)
     * une compétence à un employé.
     *
     * @param  array<string, mixed>  $data
     */
    public function assignSkill(Employee $employee, Skill $skill, array $data, User $actor): void
    {
        $this->assertCanManage($employee, $actor);

        $employee->skills()->syncWithoutDetaching([
            $skill->id => [
                'level' => $data['level'] ?? null,
                'valid_from' => $data['valid_from'] ?? null,
                'valid_until' => $data['valid_until'] ?? null,
            ],
        ]);
    }

    public function removeSkill(Employee $employee, Skill $skill, User $actor): void
    {
        $this->assertCanManage($employee, $actor);

        $employee->skills()->detach($skill->id);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function addAvailability(Employee $employee, array $data, User $actor): EmployeeAvailability
    {
        $this->assertCanManage($employee, $actor);

        return $employee->availabilities()->create($data);
    }

    public function removeAvailability(Employee $employee, EmployeeAvailability $availability, User $actor): void
    {
        $this->assertCanManage($employee, $actor);

        $availability->delete();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function resolveLaboratoryIdForCreation(array $data, User $actor): int
    {
        if ($actor->isAdministrateur()) {
            return (int) $data['laboratory_id'];
        }

        if ($actor->isResponsableLaboratoire() && $actor->employee !== null) {
            return $actor->employee->laboratory_id;
        }

        throw new AuthorizationException("Vous n'êtes pas autorisé à créer un employé.");
    }

    protected function assertCanManage(Employee $employee, User $actor): void
    {
        if ($actor->isAdministrateur()) {
            return;
        }

        if ($actor->isResponsableLaboratoire()
            && $actor->employee !== null
            && $actor->employee->laboratory_id === $employee->laboratory_id) {
            return;
        }

        throw new AuthorizationException("Vous ne pouvez pas gérer les employés d'un autre laboratoire.");
    }
}
