<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\Replacement;
use App\Models\Schedule;
use App\Models\ScheduleAssignment;
use App\Models\User;
use App\Services\Planning\ConstraintPipeline;
use App\Services\Planning\GenerationContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Recherche, propose et applique des remplacements pour une case de
 * planning absente/non couverte (Phase 11, ROADMAP.md : « recherche de
 * remplaçants » + « score de remplacement » + « validation »).
 *
 * Ne sélectionne ni n'applique jamais automatiquement un remplaçant
 * (décision K1) : candidates() ne fait que filtrer/classer, create() exige
 * toujours un employé choisi explicitement par un responsable. Réutilise
 * intégralement le pipeline de contraintes du moteur
 * (App\Services\Planning\*) sans le dupliquer ni le modifier ; l'écriture
 * de la ligne ScheduleAssignment résultante est déléguée à PlanningService
 * (décision K6).
 */
class ReplacementService
{
    public function __construct(
        protected PlanningService $planningService,
        protected PositionService $positionService,
    ) {}

    /**
     * Candidats compatibles pour remplacer une case absente/non couverte,
     * classés selon RULES.md §12 : heures déjà planifiées puis nombre de
     * samedis déjà travaillés (les critères profil/compétences/
     * disponibilité/laboratoire sont des filtres bloquants réutilisés du
     * pipeline, pas un critère de tri).
     *
     * @return Collection<int, Employee>
     */
    public function candidates(ScheduleAssignment $original, User $actor): Collection
    {
        $schedule = $original->schedule;

        $this->assertCanManage($schedule, $actor);
        $this->assertReplaceable($original);

        $settings = $schedule->laboratory->planningSettings;
        $pipeline = ConstraintPipeline::default($this->positionService);

        $employees = Employee::query()
            ->where('laboratory_id', $schedule->laboratory_id)
            ->where('active', true)
            ->where('id', '!=', $original->employee_id)
            ->get();

        return $employees
            ->map(function (Employee $employee) use ($original, $schedule, $settings, $pipeline) {
                $context = new GenerationContext(
                    employee: $employee,
                    date: $original->date->copy(),
                    laboratory: $schedule->laboratory,
                    position: $original->position,
                    positionSchedule: $original->positionSchedule,
                    settings: $settings,
                    isRestDay: false,
                    dayClosureReason: null,
                    priorAssignments: $schedule->assignments()->where('employee_id', $employee->id)->get(),
                );

                return [
                    'employee' => $employee,
                    'violation' => $pipeline->run($context),
                    'score' => $this->score($employee, $schedule),
                ];
            })
            ->filter(fn (array $c) => $c['violation'] === null)
            ->sortBy(fn (array $c) => $c['score'])
            ->pluck('employee')
            ->values();
    }

    /**
     * Crée directement un remplacement accepté (décision K5 : un seul
     * temps, cohérent avec AbsenceService::create()). Atomique : la ligne
     * ScheduleAssignment et l'enregistrement d'audit replacements sont créés
     * ensemble, ou aucun des deux.
     */
    public function create(ScheduleAssignment $original, Employee $replacementEmployee, ?string $reason, User $actor): Replacement
    {
        $this->assertCanManage($original->schedule, $actor);

        return DB::transaction(function () use ($original, $replacementEmployee, $reason, $actor) {
            $this->planningService->applyReplacement($original, $replacementEmployee, $actor);

            return Replacement::query()->create([
                'schedule_assignment_id' => $original->id,
                'absent_employee_id' => $original->employee_id,
                'replacement_employee_id' => $replacementEmployee->id,
                'reason' => $reason,
                'status' => Replacement::STATUS_ACCEPTE,
                'created_by' => $actor->id,
            ]);
        });
    }

    /**
     * Annule un remplacement déjà accepté (décision K3 : la ligne
     * ScheduleAssignment du remplaçant est supprimée par
     * PlanningService::revokeReplacement()).
     */
    public function cancel(Replacement $replacement, User $actor): Replacement
    {
        $this->assertCanManage($replacement->scheduleAssignment->schedule, $actor);

        return DB::transaction(function () use ($replacement, $actor) {
            $replacementAssignment = ScheduleAssignment::query()
                ->where('replacement_for_id', $replacement->schedule_assignment_id)
                ->where('employee_id', $replacement->replacement_employee_id)
                ->firstOrFail();

            $this->planningService->revokeReplacement($replacementAssignment, $actor);

            $replacement->update(['status' => Replacement::STATUS_ANNULE]);

            return $replacement;
        });
    }

    /**
     * @return array{0: float, 1: int, 2: int} heures déjà planifiées,
     *                                         samedis déjà travaillés, employee_id (départage déterministe) — RULES.md §12.
     */
    protected function score(Employee $employee, Schedule $schedule): array
    {
        $assignments = $schedule->assignments()
            ->where('employee_id', $employee->id)
            ->where('is_rest_day', false)
            ->whereIn('status', [
                ScheduleAssignment::STATUS_PREVU,
                ScheduleAssignment::STATUS_CONFIRME,
                ScheduleAssignment::STATUS_REMPLACEMENT,
            ])
            ->get();

        $hours = (float) $assignments->sum(
            fn (ScheduleAssignment $a) => $a->start_time !== null && $a->end_time !== null
                ? $a->start_time->diffInMinutes($a->end_time) / 60
                : 0
        );

        $saturdays = $assignments->filter(fn (ScheduleAssignment $a) => $a->date->dayOfWeek === Carbon::SATURDAY)->count();

        return [$hours, $saturdays, $employee->id];
    }

    protected function assertReplaceable(ScheduleAssignment $assignment): void
    {
        if (! in_array($assignment->status, [ScheduleAssignment::STATUS_ABSENT, ScheduleAssignment::STATUS_NON_COUVERT], true)) {
            throw ValidationException::withMessages([
                'schedule_assignment_id' => 'Seule une case absente ou non couverte peut faire l\'objet d\'un remplacement.',
            ]);
        }
    }

    protected function assertCanManage(Schedule $schedule, User $actor): void
    {
        if ($actor->isAdministrateur()) {
            return;
        }

        if ($actor->isResponsableLaboratoire()
            && $actor->employee !== null
            && $actor->employee->laboratory_id === $schedule->laboratory_id) {
            return;
        }

        throw new AuthorizationException("Vous ne pouvez pas gérer les remplacements d'un autre laboratoire.");
    }
}
