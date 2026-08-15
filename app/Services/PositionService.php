<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\Position;
use App\Models\PositionSchedule;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Applique le scoping par laboratoire indépendamment des Policies, à
 * l'identique de EmployeeService/AbsenceService (règle 7) : ces garanties
 * ne doivent jamais reposer uniquement sur l'autorisation Livewire.
 */
class PositionService
{
    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, int>  $profileIds
     * @param  array<int, int|null>  $skills  skill_id => required_level
     */
    public function create(array $data, array $profileIds, array $skills, User $actor): Position
    {
        $data['laboratory_id'] = $this->resolveLaboratoryIdForCreation($data, $actor);

        $position = Position::query()->create($data);

        $position->profiles()->sync($profileIds);
        $this->syncSkills($position, $skills);

        return $position;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, int>  $profileIds
     * @param  array<int, int|null>  $skills  skill_id => required_level
     */
    public function update(Position $position, array $data, array $profileIds, array $skills, User $actor): Position
    {
        $this->assertCanManage($position, $actor);

        // Un responsable_laboratoire ne peut jamais déplacer un poste vers
        // un autre laboratoire, même règle que pour les employés.
        if (! $actor->isAdministrateur()) {
            $data['laboratory_id'] = $position->laboratory_id;
        }

        $position->update($data);
        $position->profiles()->sync($profileIds);
        $this->syncSkills($position, $skills);

        return $position->refresh();
    }

    public function toggleActive(Position $position, User $actor): Position
    {
        $this->assertCanManage($position, $actor);

        $position->update(['active' => ! $position->active]);

        return $position;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function addSchedule(Position $position, array $data, User $actor): PositionSchedule
    {
        $this->assertCanManage($position, $actor);

        return $position->schedules()->create($data + ['active' => true]);
    }

    /**
     * Bascule l'activation d'un créneau horaire. Aucune suppression
     * physique : position_schedules.active existe précisément pour ça
     * (CLAUDE.md règle 16).
     */
    public function toggleScheduleActive(Position $position, PositionSchedule $schedule, User $actor): PositionSchedule
    {
        $this->assertCanManage($position, $actor);

        $schedule->update(['active' => ! $schedule->active]);

        return $schedule;
    }

    /**
     * Vérifie qu'un employé serait compatible avec un poste : même
     * laboratoire, profil accepté par le poste, et toutes les compétences
     * requises possédées au niveau suffisant. Pure vérification de
     * compatibilité — ne crée aucune affectation, aucun planning n'existe
     * encore (RULES.md §6-7).
     */
    public function isCompatibleWithEmployee(Position $position, Employee $employee): bool
    {
        return $position->laboratory_id === $employee->laboratory_id
            && $this->hasCompatibleProfile($position, $employee)
            && $this->hasRequiredSkills($position, $employee);
    }

    /**
     * Le profil de l'employé fait-il partie des profils acceptés par le
     * poste ? Isolé de isCompatibleWithEmployee() pour que le moteur de
     * planning (Phase 8) puisse distinguer un rejet pour profil incompatible
     * d'un rejet pour compétence manquante (RULES.md §2, règles 8 et 9).
     */
    public function hasCompatibleProfile(Position $position, Employee $employee): bool
    {
        return $position->profiles()->whereKey($employee->profile_id)->exists();
    }

    /**
     * L'employé possède-t-il, au niveau requis, toutes les compétences que
     * le poste exige ? Isolé pour la même raison que hasCompatibleProfile().
     */
    public function hasRequiredSkills(Position $position, Employee $employee): bool
    {
        foreach ($position->skills as $requiredSkill) {
            $employeeSkill = $employee->skills->firstWhere('id', $requiredSkill->id);

            if ($employeeSkill === null) {
                return false;
            }

            $requiredLevel = $requiredSkill->pivot->required_level;

            if ($requiredLevel !== null
                && ($employeeSkill->pivot->level === null || $employeeSkill->pivot->level < $requiredLevel)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<int, int|null>  $skills  skill_id => required_level
     */
    protected function syncSkills(Position $position, array $skills): void
    {
        $syncData = [];

        foreach ($skills as $skillId => $requiredLevel) {
            $syncData[$skillId] = ['required_level' => $requiredLevel];
        }

        $position->skills()->sync($syncData);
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

        throw new AuthorizationException("Vous n'êtes pas autorisé à créer un poste.");
    }

    protected function assertCanManage(Position $position, User $actor): void
    {
        if ($actor->isAdministrateur()) {
            return;
        }

        if ($actor->isResponsableLaboratoire()
            && $actor->employee !== null
            && $actor->employee->laboratory_id === $position->laboratory_id) {
            return;
        }

        throw new AuthorizationException("Vous ne pouvez pas gérer les postes d'un autre laboratoire.");
    }
}
