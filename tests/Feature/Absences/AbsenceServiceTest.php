<?php

use App\Models\Absence;
use App\Models\Employee;
use App\Models\Laboratory;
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
use App\Models\User;
use App\Services\AbsenceService;
use App\Services\PlanningService;
use Illuminate\Support\Carbon;

function absenceServiceAdmin(): User
{
    $role = Role::query()->firstOrCreate(['slug' => Role::ADMINISTRATEUR], ['name' => Role::ADMINISTRATEUR]);

    return User::factory()->create()->assignRole($role);
}

/**
 * Génère un planning réel (mardi 2026-09-01) pour un employé, afin de
 * pouvoir vérifier l'impact d'un congé sur une case déjà générée.
 *
 * @return array{employee: Employee, schedule: Schedule}
 */
function absenceServiceScenarioWithSchedule(): array
{
    $lab = Laboratory::factory()->create();
    LaboratoryOpeningHour::query()->create([
        'laboratory_id' => $lab->id, 'day_of_week' => 2, 'is_open' => true,
        'opening_time' => '08:00', 'closing_time' => '18:00',
    ]);
    $profile = Profile::factory()->create();
    $employee = Employee::factory()->create(['laboratory_id' => $lab->id, 'profile_id' => $profile->id]);
    $position = Position::factory()->create(['laboratory_id' => $lab->id]);
    $position->profiles()->attach($profile->id);
    $positionSchedule = PositionSchedule::factory()->create([
        'position_id' => $position->id, 'day_of_week' => 2, 'start_time' => '08:00', 'end_time' => '12:00',
    ]);

    $rotation = Rotation::factory()->create(['laboratory_id' => $lab->id, 'weeks_count' => 1, 'start_date' => '2026-09-01']);
    $week = RotationWeek::factory()->create(['rotation_id' => $rotation->id, 'week_number' => 1]);
    RotationAssignment::factory()->create([
        'rotation_week_id' => $week->id, 'employee_id' => $employee->id, 'day_of_week' => 2,
        'position_id' => $position->id, 'position_schedule_id' => $positionSchedule->id, 'is_rest_day' => false,
    ]);

    $schedule = app(PlanningService::class)->generate($rotation, Carbon::parse('2026-09-01'), Carbon::parse('2026-09-01'), absenceServiceAdmin());

    return compact('employee', 'schedule');
}

it('creating an overlapping congé recalculates the impacted assignment to absent', function () {
    $s = absenceServiceScenarioWithSchedule();
    expect($s['schedule']->assignments->first()->status)->toBe(ScheduleAssignment::STATUS_PREVU);

    app(AbsenceService::class)->create($s['employee'], [
        'type' => Absence::TYPE_CONGE,
        'start_datetime' => '2026-09-01 00:00:00',
        'end_datetime' => '2026-09-01 23:59:59',
    ], absenceServiceAdmin());

    $assignment = $s['schedule']->assignments->first()->fresh();

    expect($assignment->status)->toBe(ScheduleAssignment::STATUS_ABSENT)
        ->and($assignment->uncovered_reason)->toBe(ScheduleAssignment::REASON_ABSENCE);
});

it('cancelling a congé restores the recalculated assignment to prevu', function () {
    $s = absenceServiceScenarioWithSchedule();
    $actor = absenceServiceAdmin();
    $service = app(AbsenceService::class);

    $absence = $service->create($s['employee'], [
        'type' => Absence::TYPE_CONGE,
        'start_datetime' => '2026-09-01 00:00:00',
        'end_datetime' => '2026-09-01 23:59:59',
    ], $actor);
    expect($s['schedule']->assignments->first()->fresh()->status)->toBe(ScheduleAssignment::STATUS_ABSENT);

    $service->cancel($absence, $actor);

    $assignment = $s['schedule']->assignments->first()->fresh();
    expect($assignment->status)->toBe(ScheduleAssignment::STATUS_PREVU)
        ->and($assignment->uncovered_reason)->toBeNull();
});

it('does not error when the employee has no generated schedule', function () {
    $employee = Employee::factory()->create();

    $absence = app(AbsenceService::class)->create($employee, [
        'type' => Absence::TYPE_CONGE,
        'start_datetime' => '2026-09-01 00:00:00',
        'end_datetime' => '2026-09-05 23:59:59',
    ], absenceServiceAdmin());

    expect($absence)->not->toBeNull();
});

it('K2 — rolls back the congé creation itself when the recalculation fails (atomic, fail-closed)', function () {
    $employee = Employee::factory()->create();

    $this->mock(PlanningService::class, function ($mock) {
        $mock->shouldReceive('recalculateForAbsence')->andThrow(new RuntimeException('boom'));
    });

    expect(fn () => app(AbsenceService::class)->create($employee, [
        'type' => Absence::TYPE_CONGE,
        'start_datetime' => '2026-09-01 00:00:00',
        'end_datetime' => '2026-09-05 23:59:59',
    ], absenceServiceAdmin()))->toThrow(RuntimeException::class);

    expect(Absence::where('employee_id', $employee->id)->count())->toBe(0);
});

it('K2 — rolls back the cancellation itself when the recalculation fails (atomic, fail-closed)', function () {
    $absence = Absence::factory()->create(['status' => Absence::STATUS_VALIDE]);

    $this->mock(PlanningService::class, function ($mock) {
        $mock->shouldReceive('recalculateForAbsence')->andThrow(new RuntimeException('boom'));
    });

    expect(fn () => app(AbsenceService::class)->cancel($absence, absenceServiceAdmin()))
        ->toThrow(RuntimeException::class);

    expect($absence->fresh()->status)->toBe(Absence::STATUS_VALIDE);
});
