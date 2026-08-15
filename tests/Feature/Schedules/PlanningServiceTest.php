<?php

use App\Models\Absence;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\Laboratory;
use App\Models\LaboratoryClosure;
use App\Models\LaboratoryHolidayException;
use App\Models\LaboratoryOpeningHour;
use App\Models\Position;
use App\Models\PositionSchedule;
use App\Models\Profile;
use App\Models\Role;
use App\Models\Rotation;
use App\Models\RotationAssignment;
use App\Models\RotationWeek;
use App\Models\Schedule;
use App\Models\ScheduleAssignment;
use App\Models\Skill;
use App\Models\User;
use App\Services\PlanningService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

function planningAdmin(): User
{
    $role = Role::query()->firstOrCreate(['slug' => Role::ADMINISTRATEUR], ['name' => Role::ADMINISTRATEUR]);

    return User::factory()->create()->assignRole($role);
}

function planningResponsableFor(Laboratory $laboratory): User
{
    $role = Role::query()->firstOrCreate(['slug' => Role::RESPONSABLE_LABORATOIRE], ['name' => Role::RESPONSABLE_LABORATOIRE]);
    $user = User::factory()->create()->assignRole($role);

    Employee::factory()->create(['user_id' => $user->id, 'laboratory_id' => $laboratory->id]);

    return $user->fresh();
}

/**
 * Construit un scénario minimal viable : un laboratoire ouvert le mardi
 * (2026-09-01, jour de référence de tous les tests de ce fichier), un
 * employé compatible avec un poste couvrant ce jour, et une rotation d'une
 * semaine affectant cet employé à ce poste le mardi.
 *
 * @return array{lab: Laboratory, employee: Employee, position: Position, positionSchedule: PositionSchedule, rotation: Rotation}
 */
function planningScenario(int $weeksCount = 1): array
{
    $lab = Laboratory::factory()->create();
    LaboratoryOpeningHour::query()->create([
        'laboratory_id' => $lab->id, 'day_of_week' => 2, 'is_open' => true,
        'opening_time' => '08:00', 'closing_time' => '18:00',
    ]);

    $profile = Profile::factory()->create();
    $employee = Employee::factory()->create(['laboratory_id' => $lab->id, 'profile_id' => $profile->id, 'contract_hours_week' => 35]);
    $position = Position::factory()->create(['laboratory_id' => $lab->id]);
    $position->profiles()->attach($profile->id);
    $positionSchedule = PositionSchedule::factory()->create([
        'position_id' => $position->id, 'day_of_week' => 2,
        'start_time' => '08:00', 'end_time' => '12:00', 'minimum_staff' => 1,
    ]);

    $rotation = Rotation::factory()->create(['laboratory_id' => $lab->id, 'weeks_count' => $weeksCount, 'start_date' => '2026-09-01']);

    for ($week = 1; $week <= $weeksCount; $week++) {
        $rotationWeek = RotationWeek::factory()->create(['rotation_id' => $rotation->id, 'week_number' => $week]);

        RotationAssignment::factory()->create([
            'rotation_week_id' => $rotationWeek->id, 'employee_id' => $employee->id, 'day_of_week' => 2,
            'position_id' => $position->id, 'position_schedule_id' => $positionSchedule->id, 'is_rest_day' => false,
        ]);
    }

    return compact('lab', 'employee', 'position', 'positionSchedule', 'rotation');
}

// --- generate() ---

it('given a compatible employee on an open day, generation creates a prevu assignment', function () {
    $s = planningScenario();

    $schedule = app(PlanningService::class)->generate($s['rotation'], Carbon::parse('2026-09-01'), Carbon::parse('2026-09-01'), planningAdmin());

    expect($schedule->status)->toBe(Schedule::STATUS_PREVISIONNEL)
        ->and($schedule->assignments)->toHaveCount(1)
        ->and($schedule->assignments->first()->status)->toBe(ScheduleAssignment::STATUS_PREVU)
        ->and($schedule->assignments->first()->uncovered_reason)->toBeNull();
});

it('given a laboratoire fermé that day, generation creates no assignment at all', function () {
    $s = planningScenario();
    LaboratoryOpeningHour::where('laboratory_id', $s['lab']->id)->update(['is_open' => false]);

    $schedule = app(PlanningService::class)->generate($s['rotation'], Carbon::parse('2026-09-01'), Carbon::parse('2026-09-01'), planningAdmin());

    expect($schedule->assignments)->toHaveCount(0);
});

it('given a jour férié without exception, generation creates no assignment', function () {
    $s = planningScenario();
    $holiday = Holiday::factory()->create(['date' => '2026-09-01', 'active' => true]);

    $schedule = app(PlanningService::class)->generate($s['rotation'], Carbon::parse('2026-09-01'), Carbon::parse('2026-09-01'), planningAdmin());

    expect($schedule->assignments)->toHaveCount(0);
});

it('given a jour férié with an explicit exception for this laboratory, generation creates the assignment', function () {
    $s = planningScenario();
    $holiday = Holiday::factory()->create(['date' => '2026-09-01', 'active' => true]);
    LaboratoryHolidayException::query()->create(['laboratory_id' => $s['lab']->id, 'holiday_id' => $holiday->id]);

    $schedule = app(PlanningService::class)->generate($s['rotation'], Carbon::parse('2026-09-01'), Carbon::parse('2026-09-01'), planningAdmin());

    expect($schedule->assignments)->toHaveCount(1)
        ->and($schedule->assignments->first()->status)->toBe(ScheduleAssignment::STATUS_PREVU);
});

it('given an exceptional closure covering that day, generation creates no assignment', function () {
    $s = planningScenario();
    LaboratoryClosure::query()->create([
        'laboratory_id' => $s['lab']->id, 'type' => LaboratoryClosure::FERMETURE_EXCEPTIONNELLE,
        'start_datetime' => '2026-09-01 00:00:00', 'end_datetime' => '2026-09-01 23:59:59',
    ]);

    $schedule = app(PlanningService::class)->generate($s['rotation'], Carbon::parse('2026-09-01'), Carbon::parse('2026-09-01'), planningAdmin());

    expect($schedule->assignments)->toHaveCount(0);
});

it('given the employee is on congé that day, the assignment is marked absent', function () {
    $s = planningScenario();
    Absence::factory()->create([
        'employee_id' => $s['employee']->id, 'type' => Absence::TYPE_CONGE, 'status' => Absence::STATUS_VALIDE,
        'start_datetime' => '2026-09-01 00:00:00', 'end_datetime' => '2026-09-01 23:59:59',
    ]);

    $schedule = app(PlanningService::class)->generate($s['rotation'], Carbon::parse('2026-09-01'), Carbon::parse('2026-09-01'), planningAdmin());
    $assignment = $schedule->assignments->first();

    expect($assignment->status)->toBe(ScheduleAssignment::STATUS_ABSENT)
        ->and($assignment->uncovered_reason)->toBe(ScheduleAssignment::REASON_ABSENCE)
        ->and($assignment->employee_id)->toBe($s['employee']->id)
        ->and($assignment->position_id)->toBe($s['position']->id);
});

it('given an incompatible profile, the assignment is non_couvert and flagged as a staffing alert', function () {
    $s = planningScenario();
    $otherProfile = Profile::factory()->create();
    $s['employee']->update(['profile_id' => $otherProfile->id]);

    $service = app(PlanningService::class);
    $schedule = $service->generate($s['rotation'], Carbon::parse('2026-09-01'), Carbon::parse('2026-09-01'), planningAdmin());
    $assignment = $schedule->assignments->first();

    expect($assignment->status)->toBe(ScheduleAssignment::STATUS_NON_COUVERT)
        ->and($assignment->uncovered_reason)->toBe(ScheduleAssignment::REASON_PROFIL_INCOMPATIBLE)
        ->and($service->staffingAlerts($schedule))->toHaveCount(1);
});

it('given a missing required skill, the assignment is non_couvert with the correct reason', function () {
    $s = planningScenario();
    $skill = Skill::factory()->create();
    $s['position']->skills()->attach($skill->id, ['required_level' => null]);

    $schedule = app(PlanningService::class)->generate($s['rotation'], Carbon::parse('2026-09-01'), Carbon::parse('2026-09-01'), planningAdmin());

    expect($schedule->assignments->first()->uncovered_reason)->toBe(ScheduleAssignment::REASON_COMPETENCE_MANQUANTE);
});

it('generation is deterministic: two identical runs produce identical assignment data', function () {
    $s = planningScenario();
    $service = app(PlanningService::class);

    $first = $service->generate($s['rotation'], Carbon::parse('2026-09-01'), Carbon::parse('2026-09-01'), planningAdmin());
    $second = $service->generate($s['rotation'], Carbon::parse('2026-09-01'), Carbon::parse('2026-09-01'), planningAdmin());

    $normalize = fn ($schedule) => $schedule->assignments->map(fn ($a) => [
        $a->employee_id, $a->position_id, $a->position_schedule_id, $a->date->toDateString(),
        $a->start_time?->format('H:i'), $a->end_time?->format('H:i'), $a->is_rest_day, $a->status, $a->uncovered_reason,
    ])->all();

    expect($normalize($first))->toBe($normalize($second));
});

it('projects a 2-week rotation correctly across a 2-week period', function () {
    $lab = Laboratory::factory()->create();
    LaboratoryOpeningHour::query()->create(['laboratory_id' => $lab->id, 'day_of_week' => 2, 'is_open' => true, 'opening_time' => '08:00', 'closing_time' => '18:00']);
    $profile = Profile::factory()->create();
    $employeeA = Employee::factory()->create(['laboratory_id' => $lab->id, 'profile_id' => $profile->id]);
    $employeeB = Employee::factory()->create(['laboratory_id' => $lab->id, 'profile_id' => $profile->id]);
    $position = Position::factory()->create(['laboratory_id' => $lab->id]);
    $position->profiles()->attach($profile->id);
    $positionSchedule = PositionSchedule::factory()->create(['position_id' => $position->id, 'day_of_week' => 2, 'start_time' => '08:00', 'end_time' => '12:00']);

    $rotation = Rotation::factory()->create(['laboratory_id' => $lab->id, 'weeks_count' => 2, 'start_date' => '2026-09-01']);
    $week1 = RotationWeek::factory()->create(['rotation_id' => $rotation->id, 'week_number' => 1]);
    $week2 = RotationWeek::factory()->create(['rotation_id' => $rotation->id, 'week_number' => 2]);
    RotationAssignment::factory()->create(['rotation_week_id' => $week1->id, 'employee_id' => $employeeA->id, 'day_of_week' => 2, 'position_id' => $position->id, 'position_schedule_id' => $positionSchedule->id, 'is_rest_day' => false]);
    RotationAssignment::factory()->create(['rotation_week_id' => $week1->id, 'employee_id' => $employeeB->id, 'day_of_week' => 2, 'is_rest_day' => true]);
    RotationAssignment::factory()->create(['rotation_week_id' => $week2->id, 'employee_id' => $employeeA->id, 'day_of_week' => 2, 'is_rest_day' => true]);
    RotationAssignment::factory()->create(['rotation_week_id' => $week2->id, 'employee_id' => $employeeB->id, 'day_of_week' => 2, 'position_id' => $position->id, 'position_schedule_id' => $positionSchedule->id, 'is_rest_day' => false]);

    $schedule = app(PlanningService::class)->generate($rotation, Carbon::parse('2026-09-01'), Carbon::parse('2026-09-08'), planningAdmin());
    $byDate = $schedule->assignments->groupBy(fn ($a) => $a->date->toDateString());

    expect($byDate['2026-09-01']->firstWhere('employee_id', $employeeA->id)->is_rest_day)->toBeFalse()
        ->and($byDate['2026-09-01']->firstWhere('employee_id', $employeeB->id)->is_rest_day)->toBeTrue()
        ->and($byDate['2026-09-08']->firstWhere('employee_id', $employeeA->id)->is_rest_day)->toBeTrue()
        ->and($byDate['2026-09-08']->firstWhere('employee_id', $employeeB->id)->is_rest_day)->toBeFalse();
});

it('forbids a responsable_laboratoire from generating a schedule for another laboratory', function () {
    $s = planningScenario();
    $otherLab = Laboratory::factory()->create();
    $responsable = planningResponsableFor($otherLab);

    expect(fn () => app(PlanningService::class)->generate($s['rotation'], Carbon::parse('2026-09-01'), Carbon::parse('2026-09-01'), $responsable))
        ->toThrow(AuthorizationException::class);
});

// --- setAssignment() (édition manuelle, K6) ---

it('allows a valid manual edit and marks its source as manuel', function () {
    $s = planningScenario();
    $service = app(PlanningService::class);
    $schedule = $service->generate($s['rotation'], Carbon::parse('2026-09-01'), Carbon::parse('2026-09-01'), planningAdmin());
    $assignment = $schedule->assignments->first();

    $updated = $service->setAssignment($assignment, true, null, null, planningAdmin());

    expect($updated->is_rest_day)->toBeTrue()
        ->and($updated->source)->toBe(ScheduleAssignment::SOURCE_MANUEL)
        ->and($updated->schedule->fresh()->status)->toBe(Schedule::STATUS_MODIFIE);
});

it('rejects a manual edit that would violate a blocking constraint, without altering the assignment', function () {
    $s = planningScenario();
    $service = app(PlanningService::class);
    $schedule = $service->generate($s['rotation'], Carbon::parse('2026-09-01'), Carbon::parse('2026-09-01'), planningAdmin());
    $assignment = $schedule->assignments->first();

    $incompatiblePosition = Position::factory()->create(['laboratory_id' => $s['lab']->id]);
    $incompatiblePosition->profiles()->attach(Profile::factory()->create()->id);
    $incompatibleSchedule = PositionSchedule::factory()->create(['position_id' => $incompatiblePosition->id, 'day_of_week' => 2]);

    expect(fn () => $service->setAssignment($assignment, false, $incompatiblePosition, $incompatibleSchedule, planningAdmin()))
        ->toThrow(ValidationException::class);

    expect($assignment->fresh()->position_id)->toBe($s['position']->id);
});

it('refuses any manual edit on a verrouillé schedule', function () {
    $s = planningScenario();
    $service = app(PlanningService::class);
    $schedule = $service->generate($s['rotation'], Carbon::parse('2026-09-01'), Carbon::parse('2026-09-01'), planningAdmin());
    $service->validate($schedule, planningAdmin());
    $service->lock($schedule->fresh(), planningAdmin());
    $assignment = $schedule->assignments->first();

    expect(fn () => $service->setAssignment($assignment, true, null, null, planningAdmin()))
        ->toThrow(ValidationException::class);
});

// --- recalculateForAbsence() (K5 : portée cellule) ---

it('recalculates only the assignment(s) overlapping the absence and reports the impact', function () {
    $s = planningScenario();
    $service = app(PlanningService::class);
    $schedule = $service->generate($s['rotation'], Carbon::parse('2026-09-01'), Carbon::parse('2026-09-01'), planningAdmin());

    $absence = Absence::factory()->create([
        'employee_id' => $s['employee']->id, 'type' => Absence::TYPE_MALADIE, 'status' => Absence::STATUS_VALIDE,
        'start_datetime' => '2026-09-01 00:00:00', 'end_datetime' => '2026-09-01 23:59:59',
    ]);

    $report = $service->recalculateForAbsence($absence, planningAdmin());
    $assignment = $schedule->assignments->first()->fresh();

    expect($report)->toBe(['impacted' => 1, 'became_uncovered' => 1, 'resolved' => 0])
        ->and($assignment->status)->toBe(ScheduleAssignment::STATUS_ABSENT)
        ->and($assignment->uncovered_reason)->toBe(ScheduleAssignment::REASON_ABSENCE);
});

it('restores an assignment to prevu once the blocking absence no longer overlaps', function () {
    $s = planningScenario();
    $service = app(PlanningService::class);
    $schedule = $service->generate($s['rotation'], Carbon::parse('2026-09-01'), Carbon::parse('2026-09-01'), planningAdmin());

    $absence = Absence::factory()->create([
        'employee_id' => $s['employee']->id, 'type' => Absence::TYPE_MALADIE, 'status' => Absence::STATUS_VALIDE,
        'start_datetime' => '2026-09-01 00:00:00', 'end_datetime' => '2026-09-01 23:59:59',
    ]);
    $service->recalculateForAbsence($absence, planningAdmin());
    expect($schedule->assignments->first()->fresh()->status)->toBe(ScheduleAssignment::STATUS_ABSENT);

    // Le congé est annulé : le recalcul doit restaurer la case.
    $absence->update(['status' => Absence::STATUS_ANNULE]);
    $report = $service->recalculateForAbsence($absence, planningAdmin());

    expect($report)->toBe(['impacted' => 1, 'became_uncovered' => 0, 'resolved' => 1])
        ->and($schedule->assignments->first()->fresh()->status)->toBe(ScheduleAssignment::STATUS_PREVU)
        ->and($schedule->assignments->first()->fresh()->uncovered_reason)->toBeNull();
});

it('recalculating against a verrouillé schedule creates a new version and leaves the original untouched', function () {
    $s = planningScenario();
    $service = app(PlanningService::class);
    $schedule = $service->generate($s['rotation'], Carbon::parse('2026-09-01'), Carbon::parse('2026-09-01'), planningAdmin());
    $service->validate($schedule, planningAdmin());
    $schedule = $service->lock($schedule->fresh(), planningAdmin());
    $originalAssignmentStatus = $schedule->assignments->first()->status;

    $absence = Absence::factory()->create([
        'employee_id' => $s['employee']->id, 'type' => Absence::TYPE_MALADIE, 'status' => Absence::STATUS_VALIDE,
        'start_datetime' => '2026-09-01 00:00:00', 'end_datetime' => '2026-09-01 23:59:59',
    ]);

    $report = $service->recalculateForAbsence($absence, planningAdmin());

    expect($report['impacted'])->toBe(1)
        ->and($schedule->fresh()->status)->toBe(Schedule::STATUS_VERROUILLE)
        ->and($schedule->fresh()->assignments->first()->status)->toBe($originalAssignmentStatus);

    $newVersion = Schedule::query()->where('previous_version_id', $schedule->id)->sole();

    expect($newVersion->version)->toBe(2)
        ->and($newVersion->status)->toBe(Schedule::STATUS_MODIFIE)
        ->and($newVersion->assignments->first()->status)->toBe(ScheduleAssignment::STATUS_ABSENT);
});

// --- validate() / lock() ---

it('follows the previsionnel -> valide -> verrouille lifecycle and rejects out-of-order transitions', function () {
    $s = planningScenario();
    $service = app(PlanningService::class);
    $schedule = $service->generate($s['rotation'], Carbon::parse('2026-09-01'), Carbon::parse('2026-09-01'), planningAdmin());

    expect(fn () => $service->lock($schedule, planningAdmin()))->toThrow(ValidationException::class);

    $validated = $service->validate($schedule, planningAdmin());
    expect($validated->status)->toBe(Schedule::STATUS_VALIDE)
        ->and($validated->validated_at)->not->toBeNull();

    $locked = $service->lock($validated, planningAdmin());
    expect($locked->status)->toBe(Schedule::STATUS_VERROUILLE)
        ->and($locked->locked_at)->not->toBeNull();

    expect(fn () => $service->validate($locked, planningAdmin()))->toThrow(ValidationException::class);
});
