<?php

use App\Models\Absence;
use App\Models\Employee;
use App\Models\EmployeeAvailability;
use App\Models\Laboratory;
use App\Models\LaboratoryPlanningSettings;
use App\Models\Position;
use App\Models\PositionSchedule;
use App\Models\Profile;
use App\Models\ScheduleAssignment;
use App\Models\Skill;
use App\Services\Planning\Constraints\AbsenceConstraint;
use App\Services\Planning\Constraints\AvailabilityConstraint;
use App\Services\Planning\Constraints\ClosureConstraint;
use App\Services\Planning\Constraints\HolidayConstraint;
use App\Services\Planning\Constraints\MaxWorkTimeConstraint;
use App\Services\Planning\Constraints\MinimumRestConstraint;
use App\Services\Planning\Constraints\MinimumStaffingConstraint;
use App\Services\Planning\Constraints\OverlapConstraint;
use App\Services\Planning\Constraints\ProfileConstraint;
use App\Services\Planning\Constraints\SkillConstraint;
use App\Services\Planning\GenerationContext;
use App\Services\PositionService;
use Illuminate\Support\Carbon;

/**
 * @param  array<string, mixed>  $overrides
 */
function constraintContext(array $overrides = []): GenerationContext
{
    $defaults = [
        'employee' => Employee::factory()->make(['contract_hours_week' => 35]),
        'date' => Carbon::parse('2026-09-01'),
        'laboratory' => Laboratory::factory()->make(),
        'position' => null,
        'positionSchedule' => PositionSchedule::factory()->make(['start_time' => '08:00', 'end_time' => '12:00']),
        'settings' => null,
        'isRestDay' => false,
        'dayClosureReason' => null,
        'priorAssignments' => collect(),
    ];

    $merged = array_merge($defaults, $overrides);

    return new GenerationContext(...$merged);
}

// --- ClosureConstraint / HolidayConstraint ---

it('given a laboratoire_ferme day closure reason, ClosureConstraint blocks and HolidayConstraint does not', function () {
    $context = constraintContext(['dayClosureReason' => ScheduleAssignment::REASON_LABORATOIRE_FERME]);

    expect((new ClosureConstraint)->check($context)?->reason)->toBe(ScheduleAssignment::REASON_LABORATOIRE_FERME)
        ->and((new HolidayConstraint)->check($context))->toBeNull();
});

it('given a jour_ferie day closure reason, HolidayConstraint blocks and ClosureConstraint does not', function () {
    $context = constraintContext(['dayClosureReason' => ScheduleAssignment::REASON_JOUR_FERIE]);

    expect((new HolidayConstraint)->check($context)?->reason)->toBe(ScheduleAssignment::REASON_JOUR_FERIE)
        ->and((new ClosureConstraint)->check($context))->toBeNull();
});

// --- AbsenceConstraint ---

it('blocks when the employee has an active absence overlapping the candidate window', function () {
    $employee = Employee::factory()->create();
    Absence::factory()->create([
        'employee_id' => $employee->id,
        'status' => Absence::STATUS_VALIDE,
        'start_datetime' => '2026-09-01 00:00:00',
        'end_datetime' => '2026-09-01 23:59:59',
    ]);

    $context = constraintContext(['employee' => $employee]);

    expect((new AbsenceConstraint)->check($context)?->reason)->toBe(ScheduleAssignment::REASON_ABSENCE);
});

it('does not block when the absence is refused', function () {
    $employee = Employee::factory()->create();
    Absence::factory()->create([
        'employee_id' => $employee->id,
        'status' => Absence::STATUS_REFUSE,
        'start_datetime' => '2026-09-01 00:00:00',
        'end_datetime' => '2026-09-01 23:59:59',
    ]);

    expect((new AbsenceConstraint)->check(constraintContext(['employee' => $employee])))->toBeNull();
});

// --- AvailabilityConstraint (décision K3 : disponible par défaut) ---

it('does not block when no availability row exists for the date (K3)', function () {
    $employee = Employee::factory()->create();

    expect((new AvailabilityConstraint)->check(constraintContext(['employee' => $employee])))->toBeNull();
});

it('blocks on an explicit available=false row covering the candidate window', function () {
    $employee = Employee::factory()->create();
    EmployeeAvailability::factory()->create([
        'employee_id' => $employee->id,
        'date' => '2026-09-01',
        'start_time' => null,
        'end_time' => null,
        'available' => false,
    ]);

    expect((new AvailabilityConstraint)->check(constraintContext(['employee' => $employee]))?->reason)
        ->toBe(ScheduleAssignment::REASON_INDISPONIBILITE);
});

// --- OverlapConstraint ---

it('blocks when a prior assignment the same day overlaps the candidate window', function () {
    $prior = ScheduleAssignment::factory()->make([
        'date' => Carbon::parse('2026-09-01'),
        'start_time' => '07:00',
        'end_time' => '09:00',
        'is_rest_day' => false,
        'status' => ScheduleAssignment::STATUS_PREVU,
    ]);

    $context = constraintContext(['priorAssignments' => collect([$prior])]);

    expect((new OverlapConstraint)->check($context)?->reason)->toBe(ScheduleAssignment::REASON_CHEVAUCHEMENT);
});

it('does not block on a non-overlapping prior assignment the same day', function () {
    $prior = ScheduleAssignment::factory()->make([
        'date' => Carbon::parse('2026-09-01'),
        'start_time' => '13:00',
        'end_time' => '17:00',
        'is_rest_day' => false,
        'status' => ScheduleAssignment::STATUS_PREVU,
    ]);

    expect((new OverlapConstraint)->check(constraintContext(['priorAssignments' => collect([$prior])])))->toBeNull();
});

// --- MinimumRestConstraint ---

it('blocks when the rest since the previous shift is below the configured minimum', function () {
    $settings = LaboratoryPlanningSettings::factory()->make(['min_rest_hours' => 11]);
    $previous = ScheduleAssignment::factory()->make([
        'date' => Carbon::parse('2026-08-31'),
        'end_time' => '21:00',
        'is_rest_day' => false,
        'status' => ScheduleAssignment::STATUS_PREVU,
    ]);

    // 2026-09-01 08:00 - 2026-08-31 21:00 = 11h de repos exactement.
    $context = constraintContext([
        'settings' => $settings,
        'priorAssignments' => collect([$previous]),
        'positionSchedule' => PositionSchedule::factory()->make(['start_time' => '07:00', 'end_time' => '12:00']),
    ]);

    expect((new MinimumRestConstraint)->check($context)?->reason)->toBe(ScheduleAssignment::REASON_REPOS_MINIMUM);
});

it('does not block when no minimum is configured', function () {
    $previous = ScheduleAssignment::factory()->make([
        'date' => Carbon::parse('2026-08-31'),
        'end_time' => '21:00',
        'is_rest_day' => false,
        'status' => ScheduleAssignment::STATUS_PREVU,
    ]);

    $context = constraintContext(['settings' => null, 'priorAssignments' => collect([$previous])]);

    expect((new MinimumRestConstraint)->check($context))->toBeNull();
});

// --- MaxWorkTimeConstraint ---

it('blocks in bloquant mode when the weekly contract hours would be exceeded', function () {
    $settings = LaboratoryPlanningSettings::factory()->make(['max_weekly_hours_mode' => LaboratoryPlanningSettings::MODE_BLOQUANT]);
    $employee = Employee::factory()->make(['contract_hours_week' => 4]);
    $prior = ScheduleAssignment::factory()->make([
        'date' => Carbon::parse('2026-08-31'),
        'start_time' => '08:00',
        'end_time' => '12:00',
        'is_rest_day' => false,
        'status' => ScheduleAssignment::STATUS_PREVU,
    ]);

    $context = constraintContext([
        'employee' => $employee,
        'settings' => $settings,
        'priorAssignments' => collect([$prior]),
        'positionSchedule' => PositionSchedule::factory()->make(['start_time' => '08:00', 'end_time' => '12:00']),
    ]);

    expect((new MaxWorkTimeConstraint)->check($context)?->reason)->toBe(ScheduleAssignment::REASON_TEMPS_TRAVAIL_MAX);
});

it('never blocks in alerte mode (default)', function () {
    $settings = LaboratoryPlanningSettings::factory()->make(['max_weekly_hours_mode' => LaboratoryPlanningSettings::MODE_ALERTE]);
    $employee = Employee::factory()->make(['contract_hours_week' => 1]);

    $context = constraintContext(['employee' => $employee, 'settings' => $settings]);

    expect((new MaxWorkTimeConstraint)->check($context))->toBeNull();
});

// --- ProfileConstraint / SkillConstraint ---

it('blocks on an incompatible profile', function () {
    $lab = Laboratory::factory()->create();
    $employee = Employee::factory()->create(['laboratory_id' => $lab->id]);
    $position = Position::factory()->create(['laboratory_id' => $lab->id]);
    $position->profiles()->attach(Profile::factory()->create()->id);

    $context = constraintContext(['employee' => $employee, 'position' => $position]);

    expect((new ProfileConstraint(app(PositionService::class)))->check($context)?->reason)
        ->toBe(ScheduleAssignment::REASON_PROFIL_INCOMPATIBLE);
});

it('blocks on a missing required skill', function () {
    $lab = Laboratory::factory()->create();
    $employee = Employee::factory()->create(['laboratory_id' => $lab->id]);
    $position = Position::factory()->create(['laboratory_id' => $lab->id]);
    $position->profiles()->attach($employee->profile_id);
    $position->skills()->attach(Skill::factory()->create()->id, ['required_level' => null]);

    $context = constraintContext(['employee' => $employee, 'position' => $position]);

    expect((new SkillConstraint(app(PositionService::class)))->check($context)?->reason)
        ->toBe(ScheduleAssignment::REASON_COMPETENCE_MANQUANTE);
});

it('does not block a compatible employee/position pair', function () {
    $lab = Laboratory::factory()->create();
    $employee = Employee::factory()->create(['laboratory_id' => $lab->id]);
    $position = Position::factory()->create(['laboratory_id' => $lab->id]);
    $position->profiles()->attach($employee->profile_id);

    $context = constraintContext(['employee' => $employee, 'position' => $position]);
    $service = app(PositionService::class);

    expect((new ProfileConstraint($service))->check($context))->toBeNull()
        ->and((new SkillConstraint($service))->check($context))->toBeNull();
});

// --- MinimumStaffingConstraint ---

it('never blocks a single line (aggregate rule, see PlanningService::staffingAlerts)', function () {
    expect((new MinimumStaffingConstraint)->check(constraintContext()))->toBeNull();
});
