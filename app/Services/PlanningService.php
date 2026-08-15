<?php

namespace App\Services;

use App\Models\Absence;
use App\Models\Employee;
use App\Models\PlanningChangeLog;
use App\Models\Position;
use App\Models\PositionSchedule;
use App\Models\Rotation;
use App\Models\Schedule;
use App\Models\ScheduleAssignment;
use App\Models\User;
use App\Services\Planning\ConstraintPipeline;
use App\Services\Planning\ConstraintViolation;
use App\Services\Planning\GenerationContext;
use App\Services\Planning\RotationProjector;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Moteur de génération du planning (CLAUDE.md §5, ROADMAP Phase 8).
 *
 * Ne sélectionne jamais d'employé : le gabarit de rotation (Rotation /
 * RotationAssignment) fixe déjà qui travaille quel poste quel jour du cycle
 * (RULES.md §13). Ce service projette ce gabarit sur un calendrier réel et
 * applique, pour chaque ligne, le pipeline de contraintes bloquantes de
 * RULES.md §2 dans l'ordre exact — voir App\Services\Planning\ConstraintPipeline.
 */
class PlanningService
{
    public function __construct(
        protected LaboratoryService $laboratoryService,
        protected RotationProjector $projector,
        protected PositionService $positionService,
    ) {}

    /**
     * Génère un nouveau planning (version 1, statut brouillon puis
     * prévisionnel) en projetant le gabarit de rotation sur [startDate,
     * endDate]. Déterministe : à gabarit et données identiques, deux appels
     * produisent exactement le même résultat (exigence n°19).
     */
    public function generate(Rotation $rotation, Carbon $startDate, Carbon $endDate, User $actor): Schedule
    {
        $this->assertCanManageLaboratory($rotation->laboratory_id, $actor);

        return DB::transaction(function () use ($rotation, $startDate, $endDate, $actor) {
            $schedule = Schedule::query()->create([
                'laboratory_id' => $rotation->laboratory_id,
                'rotation_id' => $rotation->id,
                'start_date' => $startDate->toDateString(),
                'end_date' => $endDate->toDateString(),
                'status' => Schedule::STATUS_BROUILLON,
                'version' => 1,
                'created_by' => $actor->id,
            ]);

            $this->generateAssignments($schedule, $rotation, $startDate->copy(), $endDate->copy());

            $schedule->update([
                'status' => Schedule::STATUS_PREVISIONNEL,
                'generated_at' => now(),
            ]);

            $this->log($schedule, $actor, 'generate', Schedule::class, $schedule->id, null, [
                'status' => $schedule->status,
                'assignments' => $schedule->assignments()->count(),
            ]);

            return $schedule->fresh(['assignments']);
        });
    }

    /**
     * Modifie manuellement une case du planning déjà généré (décision K6).
     * Contrairement à RotationService::setAssignment (qui ne fait que des
     * contrôles structurels sur le gabarit), cette méthode réexécute
     * l'intégralité du pipeline de contraintes bloquantes de RULES.md §2 :
     * une intervention manuelle ne doit jamais permettre de violer une règle
     * obligatoire (RULES.md §25). Refuse toute modification directe d'un
     * planning verrouillé (RULES.md §22).
     */
    public function setAssignment(
        ScheduleAssignment $assignment,
        bool $isRestDay,
        ?Position $position,
        ?PositionSchedule $positionSchedule,
        User $actor
    ): ScheduleAssignment {
        $schedule = $assignment->schedule;

        $this->assertCanManageLaboratory($schedule->laboratory_id, $actor);

        if ($schedule->status === Schedule::STATUS_VERROUILLE) {
            throw ValidationException::withMessages([
                'status' => 'Ce planning est verrouillé : toute modification doit passer par une nouvelle version.',
            ]);
        }

        if ($isRestDay) {
            $position = null;
            $positionSchedule = null;
        } else {
            if ($position === null || $positionSchedule === null) {
                throw ValidationException::withMessages([
                    'position_id' => 'Un poste et un créneau sont requis pour un jour travaillé.',
                ]);
            }

            if ($position->laboratory_id !== $schedule->laboratory_id) {
                throw ValidationException::withMessages([
                    'position_id' => "Ce poste n'appartient pas au laboratoire de ce planning.",
                ]);
            }

            if ($positionSchedule->position_id !== $position->id) {
                throw ValidationException::withMessages([
                    'position_schedule_id' => "Ce créneau n'appartient pas au poste sélectionné.",
                ]);
            }
        }

        $laboratory = $schedule->laboratory;

        $context = new GenerationContext(
            employee: $assignment->employee,
            date: $assignment->date->copy(),
            laboratory: $laboratory,
            position: $position,
            positionSchedule: $positionSchedule,
            settings: $laboratory->planningSettings,
            isRestDay: $isRestDay,
            dayClosureReason: $this->laboratoryService->closureReasonOn($laboratory, $assignment->date),
            priorAssignments: $this->otherAssignmentsForEmployee($schedule, $assignment),
        );

        $violation = $isRestDay ? null : ConstraintPipeline::default($this->positionService)->run($context);

        if ($violation !== null) {
            throw ValidationException::withMessages([
                'position_id' => $violation->message,
            ]);
        }

        $oldValues = $assignment->only(['position_id', 'position_schedule_id', 'is_rest_day', 'status', 'uncovered_reason']);

        $assignment->update([
            'position_id' => $position?->id,
            'position_schedule_id' => $positionSchedule?->id,
            'start_time' => $context->startAt?->format('H:i:s'),
            'end_time' => $context->endAt?->format('H:i:s'),
            'is_rest_day' => $isRestDay,
            'status' => ScheduleAssignment::STATUS_PREVU,
            'uncovered_reason' => null,
            'source' => ScheduleAssignment::SOURCE_MANUEL,
        ]);

        if ($schedule->status !== Schedule::STATUS_BROUILLON) {
            $schedule->update(['status' => Schedule::STATUS_MODIFIE]);
        }

        $this->log(
            $schedule, $actor, 'manual_edit', ScheduleAssignment::class, $assignment->id,
            $oldValues, $assignment->only(['position_id', 'position_schedule_id', 'is_rest_day', 'status', 'uncovered_reason'])
        );

        return $assignment->refresh();
    }

    /**
     * Recalcule, après l'ajout ou la modification d'un congé, les seules
     * cases de planning que ce congé chevauche (décision K5 : portée
     * cellule, pas semaine entière). Ne recherche jamais de remplaçant
     * (Phase 11) : marque simplement la case absent/non_couvert si elle
     * reste bloquée, ou la restaure si elle redevient valide. Ne supprime
     * jamais une ligne existante (DATABASE.md §23). Si le planning concerné
     * est verrouillé, crée d'abord une nouvelle version et applique le
     * recalcul sur la copie (RULES.md §22/24).
     *
     * @return array{impacted: int, became_uncovered: int, resolved: int}
     */
    public function recalculateForAbsence(Absence $absence, User $actor): array
    {
        $this->assertCanManageLaboratory($absence->employee->laboratory_id, $actor);

        return DB::transaction(function () use ($absence, $actor) {
            $report = ['impacted' => 0, 'became_uncovered' => 0, 'resolved' => 0];
            $revisioned = [];

            // Réévalue toute ligne travaillée du créneau, quel que soit son
            // statut actuel : une ligne déjà absent/non_couvert doit pouvoir
            // redevenir prevu si le congé qui la bloquait est annulé (RULES.md
            // §13 "Congés et absences" : "lorsque l'absence prend fin, le
            // cycle normal reprend").
            $assignments = ScheduleAssignment::query()
                ->where('employee_id', $absence->employee_id)
                ->where('is_rest_day', false)
                ->whereBetween('date', [$absence->start_datetime->toDateString(), $absence->end_datetime->toDateString()])
                ->get();

            foreach ($assignments as $assignment) {
                $schedule = $assignment->schedule;

                if ($schedule->status === Schedule::STATUS_VERROUILLE) {
                    $newScheduleId = $revisioned[$schedule->id]
                        ??= $this->cloneScheduleAsNewVersion($schedule, $actor)->id;

                    $assignment = ScheduleAssignment::query()
                        ->where('schedule_id', $newScheduleId)
                        ->where('employee_id', $assignment->employee_id)
                        ->where('date', $assignment->date)
                        ->firstOrFail();

                    $schedule = $assignment->schedule;
                }

                $report['impacted']++;

                $laboratory = $schedule->laboratory;

                $context = new GenerationContext(
                    employee: $absence->employee,
                    date: $assignment->date->copy(),
                    laboratory: $laboratory,
                    position: $assignment->position,
                    positionSchedule: $assignment->positionSchedule,
                    settings: $laboratory->planningSettings,
                    isRestDay: false,
                    dayClosureReason: $this->laboratoryService->closureReasonOn($laboratory, $assignment->date),
                    priorAssignments: $this->otherAssignmentsForEmployee($schedule, $assignment),
                );

                $violation = ConstraintPipeline::default($this->positionService)->run($context);
                $newStatus = $this->statusFor(false, $violation);

                if ($newStatus === $assignment->status && $violation?->reason === $assignment->uncovered_reason) {
                    continue;
                }

                $oldValues = $assignment->only(['status', 'uncovered_reason']);

                $assignment->update([
                    'status' => $newStatus,
                    'uncovered_reason' => $violation?->reason,
                ]);

                $violation !== null ? $report['became_uncovered']++ : $report['resolved']++;

                $this->log(
                    $schedule, $actor, 'recalculate_absence', ScheduleAssignment::class, $assignment->id,
                    $oldValues, $assignment->only(['status', 'uncovered_reason']),
                    "Recalcul suite au congé #{$absence->id}."
                );

                if (in_array($schedule->status, [Schedule::STATUS_PREVISIONNEL, Schedule::STATUS_VALIDE], true)) {
                    $schedule->update(['status' => Schedule::STATUS_MODIFIE]);
                }
            }

            return $report;
        });
    }

    /**
     * Valide un planning prévisionnel ou modifié (RULES.md §21). Un planning
     * en brouillon (génération incomplète) ou déjà verrouillé ne peut pas
     * être validé directement.
     */
    public function validate(Schedule $schedule, User $actor): Schedule
    {
        $this->assertCanManageLaboratory($schedule->laboratory_id, $actor);

        if (! in_array($schedule->status, [Schedule::STATUS_PREVISIONNEL, Schedule::STATUS_MODIFIE], true)) {
            throw ValidationException::withMessages([
                'status' => 'Seul un planning prévisionnel ou modifié peut être validé.',
            ]);
        }

        $oldValues = $schedule->only(['status', 'validated_at', 'validated_by']);

        $schedule->update([
            'status' => Schedule::STATUS_VALIDE,
            'validated_at' => now(),
            'validated_by' => $actor->id,
        ]);

        $this->log(
            $schedule, $actor, 'validate', Schedule::class, $schedule->id,
            $oldValues, $schedule->only(['status', 'validated_at', 'validated_by'])
        );

        return $schedule->refresh();
    }

    /**
     * Verrouille un planning validé (RULES.md §22) : au-delà de ce point,
     * toute modification doit passer par une nouvelle version
     * (setAssignment()/recalculateForAbsence() refusent/versionnent en
     * conséquence).
     */
    public function lock(Schedule $schedule, User $actor): Schedule
    {
        $this->assertCanManageLaboratory($schedule->laboratory_id, $actor);

        if ($schedule->status !== Schedule::STATUS_VALIDE) {
            throw ValidationException::withMessages([
                'status' => 'Seul un planning validé peut être verrouillé.',
            ]);
        }

        $oldValues = $schedule->only(['status', 'locked_at']);

        $schedule->update([
            'status' => Schedule::STATUS_VERROUILLE,
            'locked_at' => now(),
        ]);

        $this->log(
            $schedule, $actor, 'lock', Schedule::class, $schedule->id,
            $oldValues, $schedule->only(['status', 'locked_at'])
        );

        return $schedule->refresh();
    }

    /**
     * Crée la ligne ScheduleAssignment concrète d'un remplacement accepté
     * (Phase 11, décision K2) : la ligne originale (employé absent/non
     * couvert) n'est jamais mutée — une NOUVELLE ligne est créée pour
     * l'employé remplaçant, sur le même poste/créneau/date, reliée à
     * l'originale via replacement_for_id. Réexécute l'intégralité du
     * pipeline de contraintes bloquantes de RULES.md §2 pour l'employé
     * remplaçant (RULES.md §11 : "un remplaçant doit respecter les mêmes
     * contraintes qu'une affectation normale") — aucune logique du moteur
     * n'est dupliquée, ni modifiée. Refuse sur planning verrouillé (décision K4).
     */
    public function applyReplacement(ScheduleAssignment $original, Employee $replacementEmployee, User $actor): ScheduleAssignment
    {
        $schedule = $original->schedule;

        $this->assertCanManageLaboratory($schedule->laboratory_id, $actor);

        if ($schedule->status === Schedule::STATUS_VERROUILLE) {
            throw ValidationException::withMessages([
                'status' => 'Ce planning est verrouillé : aucun remplacement ne peut y être ajouté.',
            ]);
        }

        if (! in_array($original->status, [ScheduleAssignment::STATUS_ABSENT, ScheduleAssignment::STATUS_NON_COUVERT], true)) {
            throw ValidationException::withMessages([
                'schedule_assignment_id' => 'Seule une case absente ou non couverte peut faire l\'objet d\'un remplacement.',
            ]);
        }

        if (ScheduleAssignment::query()->where('replacement_for_id', $original->id)->exists()) {
            throw ValidationException::withMessages([
                'schedule_assignment_id' => 'Cette case a déjà un remplacement actif : annulez-le avant d\'en proposer un autre.',
            ]);
        }

        $laboratory = $schedule->laboratory;

        $context = new GenerationContext(
            employee: $replacementEmployee,
            date: $original->date->copy(),
            laboratory: $laboratory,
            position: $original->position,
            positionSchedule: $original->positionSchedule,
            settings: $laboratory->planningSettings,
            isRestDay: false,
            dayClosureReason: null,
            priorAssignments: $schedule->assignments()->where('employee_id', $replacementEmployee->id)->get(),
        );

        $violation = ConstraintPipeline::default($this->positionService)->run($context);

        if ($violation !== null) {
            throw ValidationException::withMessages([
                'replacement_employee_id' => $violation->message,
            ]);
        }

        $replacementAssignment = $schedule->assignments()->create([
            'employee_id' => $replacementEmployee->id,
            'position_id' => $original->position_id,
            'position_schedule_id' => $original->position_schedule_id,
            'rotation_assignment_id' => null,
            'date' => $original->date->toDateString(),
            'start_time' => $context->startAt?->format('H:i:s'),
            'end_time' => $context->endAt?->format('H:i:s'),
            'is_rest_day' => false,
            'status' => ScheduleAssignment::STATUS_REMPLACEMENT,
            'source' => ScheduleAssignment::SOURCE_REMPLACEMENT,
            'replacement_for_id' => $original->id,
        ]);

        if (in_array($schedule->status, [Schedule::STATUS_PREVISIONNEL, Schedule::STATUS_VALIDE], true)) {
            $schedule->update(['status' => Schedule::STATUS_MODIFIE]);
        }

        $this->log(
            $schedule, $actor, 'replacement_applied', ScheduleAssignment::class, $replacementAssignment->id,
            ['replacement_for_id' => $original->id, 'employee_id' => null],
            $replacementAssignment->only(['replacement_for_id', 'employee_id'])
        );

        return $replacementAssignment->refresh();
    }

    /**
     * Annule un remplacement déjà appliqué (décision K3) : la ligne
     * ScheduleAssignment du remplaçant est physiquement supprimée — elle ne
     * représente pas une occurrence du gabarit (contrairement aux lignes
     * générées, jamais supprimées, DATABASE.md §23), seulement un
     * arrangement ponctuel qui n'a plus lieu d'être. La case redevient
     * non couverte du simple fait qu'aucune ligne de remplacement actif ne
     * subsiste pour la ligne originale. Refuse sur planning verrouillé
     * (décision K4, symétrique à applyReplacement()).
     */
    public function revokeReplacement(ScheduleAssignment $replacementAssignment, User $actor): void
    {
        $schedule = $replacementAssignment->schedule;

        $this->assertCanManageLaboratory($schedule->laboratory_id, $actor);

        if ($schedule->status === Schedule::STATUS_VERROUILLE) {
            throw ValidationException::withMessages([
                'status' => 'Ce planning est verrouillé : le remplacement ne peut pas être annulé directement.',
            ]);
        }

        if ($replacementAssignment->source !== ScheduleAssignment::SOURCE_REMPLACEMENT || $replacementAssignment->replacement_for_id === null) {
            throw ValidationException::withMessages([
                'schedule_assignment_id' => "Cette ligne n'est pas un remplacement.",
            ]);
        }

        $this->log(
            $schedule, $actor, 'replacement_revoked', ScheduleAssignment::class, $replacementAssignment->id,
            $replacementAssignment->only(['replacement_for_id', 'employee_id']),
            null
        );

        $replacementAssignment->delete();

        if (in_array($schedule->status, [Schedule::STATUS_PREVISIONNEL, Schedule::STATUS_VALIDE], true)) {
            $schedule->update(['status' => Schedule::STATUS_MODIFIE]);
        }
    }

    /**
     * Résumé chiffré d'un planning (UI.md §14) : nombre d'affectations par
     * statut, utile à l'écran de confirmation après génération et au rapport
     * de recalcul (RULES.md §27, mode simulation).
     *
     * @return array<string, int>
     */
    public function summary(Schedule $schedule): array
    {
        $counts = $schedule->assignments()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $summary = ['total' => (int) $counts->sum()];

        foreach (ScheduleAssignment::STATUSES as $status) {
            $summary[$status] = (int) ($counts[$status] ?? 0);
        }

        return $summary;
    }

    /**
     * Alertes d'effectif minimum (RULES.md §17, règle 10 de RULES.md §2) :
     * agrégat par (position_schedule, date), calculé après génération — voir
     * App\Services\Planning\Constraints\MinimumStaffingConstraint.
     *
     * @return array<int, array{position_schedule_id: int, date: string, staffed: int, minimum: int}>
     */
    public function staffingAlerts(Schedule $schedule): array
    {
        // Regroupe TOUTES les lignes du créneau (y compris non_couvert/absent),
        // pas seulement celles couvertes : un poste dont l'unique candidat est
        // devenu non_couvert doit alerter avec 0 personne couvrante, pas
        // disparaître silencieusement de l'agrégat (RULES.md §17).
        $assignments = $schedule->assignments()
            ->whereNotNull('position_schedule_id')
            ->with('positionSchedule')
            ->get()
            ->groupBy(fn (ScheduleAssignment $a) => $a->position_schedule_id.'|'.$a->date->toDateString());

        $alerts = [];

        foreach ($assignments as $group) {
            /** @var ScheduleAssignment $first */
            $first = $group->first();
            $minimum = $first->positionSchedule?->minimum_staff ?? 0;

            $staffed = $group->filter(
                fn (ScheduleAssignment $a) => in_array($a->status, [ScheduleAssignment::STATUS_PREVU, ScheduleAssignment::STATUS_CONFIRME], true)
            )->count();

            if ($staffed < $minimum) {
                $alerts[] = [
                    'position_schedule_id' => $first->position_schedule_id,
                    'date' => $first->date->toDateString(),
                    'staffed' => $staffed,
                    'minimum' => $minimum,
                ];
            }
        }

        return $alerts;
    }

    protected function generateAssignments(Schedule $schedule, Rotation $rotation, Carbon $startDate, Carbon $endDate): void
    {
        $laboratory = $rotation->laboratory;
        $settings = $laboratory->planningSettings;
        $pipeline = ConstraintPipeline::default($this->positionService);
        $created = collect();

        for ($date = $startDate->copy(); $date->lte($endDate); $date->addDay()) {
            if ($this->laboratoryService->closureReasonOn($laboratory, $date) !== null) {
                // CLAUDE.md §7-8 : un laboratoire fermé (fermeture ou jour
                // férié sans exception) ne reçoit AUCUNE affectation, pas
                // même une ligne "non_couvert".
                continue;
            }

            $rotationAssignments = $this->projector->assignmentsFor($rotation, $date);

            foreach ($rotationAssignments as $rotationAssignment) {
                $employee = $rotationAssignment->employee;

                $context = new GenerationContext(
                    employee: $employee,
                    date: $date->copy(),
                    laboratory: $laboratory,
                    position: $rotationAssignment->position,
                    positionSchedule: $rotationAssignment->positionSchedule,
                    settings: $settings,
                    isRestDay: $rotationAssignment->is_rest_day,
                    dayClosureReason: null,
                    priorAssignments: $created->where('employee_id', $employee->id)->values(),
                );

                $violation = $rotationAssignment->is_rest_day ? null : $pipeline->run($context);

                // position_id/position_schedule_id/horaires reflètent toujours ce que
                // prévoit le gabarit, même en cas de blocage : c'est status (et non la
                // présence de ces champs) qui indique si l'affectation s'est
                // matérialisée. Nécessaire pour que l'alerte d'effectif minimum et
                // l'écran de planning sachent quel poste reste à couvrir (RULES.md §17/§26).
                $assignment = $schedule->assignments()->create([
                    'employee_id' => $employee->id,
                    'position_id' => $rotationAssignment->position_id,
                    'position_schedule_id' => $rotationAssignment->position_schedule_id,
                    'rotation_assignment_id' => $rotationAssignment->id,
                    'date' => $date->toDateString(),
                    'start_time' => $context->startAt?->format('H:i:s'),
                    'end_time' => $context->endAt?->format('H:i:s'),
                    'is_rest_day' => $rotationAssignment->is_rest_day,
                    'status' => $this->statusFor($rotationAssignment->is_rest_day, $violation),
                    'uncovered_reason' => $violation?->reason,
                    'source' => ScheduleAssignment::SOURCE_AUTOMATIQUE,
                ]);

                $created->push($assignment);
            }
        }
    }

    /**
     * @return Collection<int, ScheduleAssignment>
     */
    protected function otherAssignmentsForEmployee(Schedule $schedule, ScheduleAssignment $exclude): Collection
    {
        return $schedule->assignments()
            ->where('employee_id', $exclude->employee_id)
            ->where('id', '!=', $exclude->id)
            ->orderBy('date')
            ->get();
    }

    /**
     * Clone un planning verrouillé en une nouvelle version modifiable
     * (RULES.md §22-24) : l'ancienne version reste intacte et accessible via
     * previous_version_id, seule la copie est ensuite modifiée par l'appelant.
     */
    protected function cloneScheduleAsNewVersion(Schedule $old, User $actor): Schedule
    {
        $new = Schedule::query()->create([
            'laboratory_id' => $old->laboratory_id,
            'rotation_id' => $old->rotation_id,
            'start_date' => $old->start_date,
            'end_date' => $old->end_date,
            'status' => Schedule::STATUS_MODIFIE,
            'version' => $old->version + 1,
            'previous_version_id' => $old->id,
            'generated_at' => $old->generated_at,
            'created_by' => $actor->id,
        ]);

        foreach ($old->assignments as $assignment) {
            $new->assignments()->create($assignment->only([
                'employee_id', 'position_id', 'position_schedule_id', 'rotation_assignment_id',
                'date', 'start_time', 'end_time', 'is_rest_day', 'status', 'uncovered_reason', 'source',
            ]));
        }

        $this->log(
            $new, $actor, 'new_version', Schedule::class, $new->id,
            ['previous_version_id' => null], ['previous_version_id' => $old->id],
            'Nouvelle version créée automatiquement pour recalcul (planning précédent verrouillé).'
        );

        return $new;
    }

    protected function statusFor(bool $isRestDay, ?ConstraintViolation $violation): string
    {
        if ($isRestDay || $violation === null) {
            return ScheduleAssignment::STATUS_PREVU;
        }

        return $violation->reason === ScheduleAssignment::REASON_ABSENCE
            ? ScheduleAssignment::STATUS_ABSENT
            : ScheduleAssignment::STATUS_NON_COUVERT;
    }

    /**
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    protected function log(Schedule $schedule, User $actor, string $action, string $entityType, ?int $entityId, ?array $oldValues, ?array $newValues, ?string $reason = null): PlanningChangeLog
    {
        return $schedule->changeLogs()->create([
            'user_id' => $actor->id,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'reason' => $reason,
        ]);
    }

    protected function assertCanManageLaboratory(int $laboratoryId, User $actor): void
    {
        if ($actor->isAdministrateur()) {
            return;
        }

        if ($actor->isResponsableLaboratoire()
            && $actor->employee !== null
            && $actor->employee->laboratory_id === $laboratoryId) {
            return;
        }

        throw new AuthorizationException("Vous ne pouvez pas gérer le planning d'un autre laboratoire.");
    }
}
