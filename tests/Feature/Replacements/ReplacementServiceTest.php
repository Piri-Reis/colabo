<?php

use App\Models\Absence;
use App\Models\Employee;
use App\Models\Laboratory;
use App\Models\LaboratoryOpeningHour;
use App\Models\Position;
use App\Models\PositionSchedule;
use App\Models\Profile;
use App\Models\Replacement;
use App\Models\Role;
use App\Models\Rotation;
use App\Models\RotationAssignment;
use App\Models\RotationWeek;
use App\Models\Schedule;
use App\Models\ScheduleAssignment;
use App\Models\User;
use App\Services\PlanningService;
use App\Services\ReplacementService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

function replacementAdmin(): User
{
    $role = Role::query()->firstOrCreate(['slug' => Role::ADMINISTRATEUR], ['name' => Role::ADMINISTRATEUR]);

    return User::factory()->create()->assignRole($role);
}

function replacementResponsableFor(Laboratory $laboratory): User
{
    $role = Role::query()->firstOrCreate(['slug' => Role::RESPONSABLE_LABORATOIRE], ['name' => Role::RESPONSABLE_LABORATOIRE]);
    $user = User::factory()->create()->assignRole($role);

    Employee::factory()->create(['user_id' => $user->id, 'laboratory_id' => $laboratory->id]);

    return $user->fresh();
}

/**
 * Génère un planning (mardi 2026-09-01) puis rend l'affectation de
 * l'employé absent/non_couverte, prête à faire l'objet d'un remplacement.
 *
 * @return array{lab: Laboratory, employee: Employee, position: Position, positionSchedule: PositionSchedule, schedule: Schedule, original: ScheduleAssignment}
 */
function replacementScenario(): array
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

    $admin = replacementAdmin();
    $schedule = app(PlanningService::class)->generate($rotation, Carbon::parse('2026-09-01'), Carbon::parse('2026-09-01'), $admin);

    $absence = Absence::factory()->create([
        'employee_id' => $employee->id, 'type' => Absence::TYPE_MALADIE, 'status' => Absence::STATUS_VALIDE,
        'start_datetime' => '2026-09-01 00:00:00', 'end_datetime' => '2026-09-01 23:59:59',
    ]);
    app(PlanningService::class)->recalculateForAbsence($absence, $admin);

    $original = $schedule->assignments->first()->fresh();

    return compact('lab', 'employee', 'position', 'positionSchedule', 'schedule', 'original');
}

// --- candidates() ---

it('excludes an employee with an incompatible profile from candidates', function () {
    $s = replacementScenario();
    $incompatible = Employee::factory()->create(['laboratory_id' => $s['lab']->id, 'profile_id' => Profile::factory()->create()->id]);

    $candidates = app(ReplacementService::class)->candidates($s['original'], replacementAdmin());

    expect($candidates->pluck('id'))->not->toContain($incompatible->id);
});

it('excludes the originally absent employee from their own candidate list', function () {
    $s = replacementScenario();

    $candidates = app(ReplacementService::class)->candidates($s['original'], replacementAdmin());

    expect($candidates->pluck('id'))->not->toContain($s['employee']->id);
});

it('excludes an employee from another laboratory', function () {
    $s = replacementScenario();
    $otherLabEmployee = Employee::factory()->create(['profile_id' => $s['employee']->profile_id]);

    $candidates = app(ReplacementService::class)->candidates($s['original'], replacementAdmin());

    expect($candidates->pluck('id'))->not->toContain($otherLabEmployee->id);
});

it('ranks a less-loaded compatible candidate before a busier one (RULES.md §12)', function () {
    $s = replacementScenario();
    $profile = $s['employee']->profile_id;
    $busy = Employee::factory()->create(['laboratory_id' => $s['lab']->id, 'profile_id' => $profile]);
    $free = Employee::factory()->create(['laboratory_id' => $s['lab']->id, 'profile_id' => $profile]);

    $otherSchedule = PositionSchedule::factory()->create(['position_id' => $s['position']->id, 'day_of_week' => 3, 'start_time' => '08:00', 'end_time' => '16:00']);
    $s['schedule']->assignments()->create([
        'employee_id' => $busy->id, 'position_id' => $s['position']->id, 'position_schedule_id' => $otherSchedule->id,
        'date' => '2026-09-02', 'start_time' => '08:00', 'end_time' => '16:00', 'is_rest_day' => false,
        'status' => ScheduleAssignment::STATUS_PREVU, 'source' => ScheduleAssignment::SOURCE_MANUEL,
    ]);

    $candidates = app(ReplacementService::class)->candidates($s['original'], replacementAdmin());
    $order = $candidates->pluck('id')->values()->all();

    expect(array_search($free->id, $order, true))->toBeLessThan(array_search($busy->id, $order, true));
});

it('rejects candidates() for an assignment that is not absent/non_couvert', function () {
    $s = replacementScenario();
    $s['original']->update(['status' => ScheduleAssignment::STATUS_PREVU]);

    expect(fn () => app(ReplacementService::class)->candidates($s['original'], replacementAdmin()))
        ->toThrow(ValidationException::class);
});

// --- create() ---

it('creates a replacement: new ScheduleAssignment row + accepted audit row, original untouched', function () {
    $s = replacementScenario();
    $profile = $s['employee']->profile_id;
    $replacementEmployee = Employee::factory()->create(['laboratory_id' => $s['lab']->id, 'profile_id' => $profile]);

    $replacement = app(ReplacementService::class)->create($s['original'], $replacementEmployee, 'motif de test', replacementAdmin());

    expect($replacement->status)->toBe(Replacement::STATUS_ACCEPTE)
        ->and($replacement->absent_employee_id)->toBe($s['employee']->id)
        ->and($replacement->replacement_employee_id)->toBe($replacementEmployee->id)
        ->and($replacement->reason)->toBe('motif de test');

    $newRow = ScheduleAssignment::where('replacement_for_id', $s['original']->id)->sole();
    expect($newRow->employee_id)->toBe($replacementEmployee->id)
        ->and($newRow->status)->toBe(ScheduleAssignment::STATUS_REMPLACEMENT)
        ->and($newRow->source)->toBe(ScheduleAssignment::SOURCE_REMPLACEMENT)
        ->and($newRow->position_id)->toBe($s['position']->id);

    $original = $s['original']->fresh();
    expect($original->status)->toBe(ScheduleAssignment::STATUS_ABSENT)
        ->and($original->employee_id)->toBe($s['employee']->id);
});

it('rejects create() for an incompatible employee, creating neither row (atomic)', function () {
    $s = replacementScenario();
    $incompatible = Employee::factory()->create(['laboratory_id' => $s['lab']->id, 'profile_id' => Profile::factory()->create()->id]);

    expect(fn () => app(ReplacementService::class)->create($s['original'], $incompatible, null, replacementAdmin()))
        ->toThrow(ValidationException::class);

    expect(Replacement::count())->toBe(0)
        ->and(ScheduleAssignment::where('replacement_for_id', $s['original']->id)->exists())->toBeFalse();
});

it('rejects a second replacement while one is already active for the same case', function () {
    $s = replacementScenario();
    $profile = $s['employee']->profile_id;
    $first = Employee::factory()->create(['laboratory_id' => $s['lab']->id, 'profile_id' => $profile]);
    $second = Employee::factory()->create(['laboratory_id' => $s['lab']->id, 'profile_id' => $profile]);
    app(ReplacementService::class)->create($s['original'], $first, null, replacementAdmin());

    expect(fn () => app(ReplacementService::class)->create($s['original'], $second, null, replacementAdmin()))
        ->toThrow(ValidationException::class);
});

it('refuses to create a replacement on a verrouillé schedule (K4)', function () {
    $s = replacementScenario();
    $service = app(PlanningService::class);
    $admin = replacementAdmin();
    $service->validate($s['schedule'], $admin);
    $service->lock($s['schedule']->fresh(), $admin);
    $replacementEmployee = Employee::factory()->create(['laboratory_id' => $s['lab']->id, 'profile_id' => $s['employee']->profile_id]);

    expect(fn () => app(ReplacementService::class)->create($s['original']->fresh(), $replacementEmployee, null, $admin))
        ->toThrow(ValidationException::class);
});

it('forbids a responsable_laboratoire from creating a replacement in another laboratory', function () {
    $s = replacementScenario();
    $otherLab = Laboratory::factory()->create();
    $responsable = replacementResponsableFor($otherLab);
    $replacementEmployee = Employee::factory()->create(['laboratory_id' => $s['lab']->id, 'profile_id' => $s['employee']->profile_id]);

    expect(fn () => app(ReplacementService::class)->create($s['original'], $replacementEmployee, null, $responsable))
        ->toThrow(AuthorizationException::class);
});

// --- cancel() ---

it('cancelling a replacement deletes the ScheduleAssignment row and marks the audit row annule (K3)', function () {
    $s = replacementScenario();
    $replacementEmployee = Employee::factory()->create(['laboratory_id' => $s['lab']->id, 'profile_id' => $s['employee']->profile_id]);
    $service = app(ReplacementService::class);
    $admin = replacementAdmin();
    $replacement = $service->create($s['original'], $replacementEmployee, null, $admin);

    $service->cancel($replacement, $admin);

    expect($replacement->fresh()->status)->toBe(Replacement::STATUS_ANNULE)
        ->and(ScheduleAssignment::where('replacement_for_id', $s['original']->id)->exists())->toBeFalse()
        ->and($s['original']->fresh()->status)->toBe(ScheduleAssignment::STATUS_ABSENT);
});
