<?php

use App\Models\Employee;
use App\Models\Laboratory;
use App\Models\Position;
use App\Models\PositionSchedule;
use App\Models\Profile;
use App\Models\Role;
use App\Models\Rotation;
use App\Models\RotationAssignment;
use App\Models\Skill;
use App\Models\User;
use App\Services\RotationService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

function rotationServiceAdmin(): User
{
    $role = Role::query()->firstOrCreate(['slug' => Role::ADMINISTRATEUR], ['name' => Role::ADMINISTRATEUR]);

    return User::factory()->create()->assignRole($role);
}

function rotationServiceResponsableFor(Laboratory $laboratory): User
{
    $role = Role::query()->firstOrCreate(['slug' => Role::RESPONSABLE_LABORATOIRE], ['name' => Role::RESPONSABLE_LABORATOIRE]);
    $user = User::factory()->create()->assignRole($role);

    Employee::factory()->create(['user_id' => $user->id, 'laboratory_id' => $laboratory->id]);

    return $user->fresh();
}

// --- create() ---

it('creates a rotation and automatically generates its weeks', function () {
    $lab = Laboratory::factory()->create();

    $rotation = app(RotationService::class)->create([
        'laboratory_id' => $lab->id,
        'name' => 'Cycle standard',
        'description' => null,
        'weeks_count' => 3,
        'start_date' => '2026-09-01',
        'active' => true,
    ], rotationServiceAdmin());

    expect($rotation->weeks)->toHaveCount(3)
        ->and($rotation->weeks->pluck('week_number')->sort()->values()->all())->toBe([1, 2, 3]);
});

it('a responsable_laboratoire creating a rotation is always pinned to their own laboratory', function () {
    $ownLab = Laboratory::factory()->create();
    $otherLab = Laboratory::factory()->create();
    $responsable = rotationServiceResponsableFor($ownLab);

    $rotation = app(RotationService::class)->create([
        'laboratory_id' => $otherLab->id,
        'name' => 'Cycle',
        'description' => null,
        'weeks_count' => 2,
        'start_date' => '2026-09-01',
        'active' => true,
    ], $responsable);

    expect($rotation->laboratory_id)->toBe($ownLab->id);
});

it('a responsable_laboratoire without a linked employee cannot create a rotation', function () {
    $role = Role::query()->firstOrCreate(['slug' => Role::RESPONSABLE_LABORATOIRE], ['name' => Role::RESPONSABLE_LABORATOIRE]);
    $responsable = User::factory()->create()->assignRole($role);
    $lab = Laboratory::factory()->create();

    expect(fn () => app(RotationService::class)->create([
        'laboratory_id' => $lab->id,
        'name' => 'Cycle',
        'description' => null,
        'weeks_count' => 2,
        'start_date' => '2026-09-01',
        'active' => true,
    ], $responsable))->toThrow(AuthorizationException::class);
});

// --- update() ---

it('ignores attempts to change weeks_count or laboratory_id on update (K6)', function () {
    $lab = Laboratory::factory()->create();
    $otherLab = Laboratory::factory()->create();
    $rotation = app(RotationService::class)->create([
        'laboratory_id' => $lab->id,
        'name' => 'Cycle',
        'description' => null,
        'weeks_count' => 2,
        'start_date' => '2026-09-01',
        'active' => true,
    ], rotationServiceAdmin());

    $updated = app(RotationService::class)->update($rotation, [
        'laboratory_id' => $otherLab->id,
        'name' => 'Cycle renommé',
        'description' => null,
        'weeks_count' => 3,
        'start_date' => '2026-09-01',
        'active' => true,
    ], rotationServiceAdmin());

    expect($updated->weeks_count)->toBe(2)
        ->and($updated->laboratory_id)->toBe($lab->id)
        ->and($updated->name)->toBe('Cycle renommé');
});

it('forbids a responsable_laboratoire from updating a rotation of another laboratory', function () {
    $ownLab = Laboratory::factory()->create();
    $otherLab = Laboratory::factory()->create();
    $responsable = rotationServiceResponsableFor($ownLab);
    $rotation = Rotation::factory()->create(['laboratory_id' => $otherLab->id]);

    expect(fn () => app(RotationService::class)->update($rotation, ['name' => 'x'], $responsable))
        ->toThrow(AuthorizationException::class);
});

it('toggles a rotation active state', function () {
    $rotation = Rotation::factory()->create(['active' => true]);

    app(RotationService::class)->toggleActive($rotation, rotationServiceAdmin());

    expect($rotation->fresh()->active)->toBeFalse();
});

// --- setAssignment() ---

it('sets a rest day, nulling position and schedule even if provided', function () {
    $lab = Laboratory::factory()->create();
    $employee = Employee::factory()->create(['laboratory_id' => $lab->id]);
    $position = Position::factory()->create(['laboratory_id' => $lab->id]);
    $schedule = PositionSchedule::factory()->create(['position_id' => $position->id]);
    $rotation = app(RotationService::class)->create([
        'laboratory_id' => $lab->id, 'name' => 'Cycle', 'description' => null,
        'weeks_count' => 1, 'start_date' => '2026-09-01', 'active' => true,
    ], rotationServiceAdmin());
    $week = $rotation->weeks->first();

    $assignment = app(RotationService::class)->setAssignment(
        $week, $employee, 1, true, $position, $schedule, rotationServiceAdmin()
    );

    expect($assignment->is_rest_day)->toBeTrue()
        ->and($assignment->position_id)->toBeNull()
        ->and($assignment->position_schedule_id)->toBeNull();
});

it('rejects a work day without a position and schedule', function () {
    $lab = Laboratory::factory()->create();
    $employee = Employee::factory()->create(['laboratory_id' => $lab->id]);
    $rotation = Rotation::factory()->create(['laboratory_id' => $lab->id]);
    $week = $rotation->weeks()->create(['week_number' => 1]);

    expect(fn () => app(RotationService::class)->setAssignment(
        $week, $employee, 1, false, null, null, rotationServiceAdmin()
    ))->toThrow(ValidationException::class);
});

it('rejects a schedule that does not belong to the selected position', function () {
    $lab = Laboratory::factory()->create();
    $employee = Employee::factory()->create(['laboratory_id' => $lab->id]);
    $position = Position::factory()->create(['laboratory_id' => $lab->id]);
    $otherPosition = Position::factory()->create(['laboratory_id' => $lab->id]);
    $foreignSchedule = PositionSchedule::factory()->create(['position_id' => $otherPosition->id]);
    $rotation = Rotation::factory()->create(['laboratory_id' => $lab->id]);
    $week = $rotation->weeks()->create(['week_number' => 1]);

    expect(fn () => app(RotationService::class)->setAssignment(
        $week, $employee, 1, false, $position, $foreignSchedule, rotationServiceAdmin()
    ))->toThrow(ValidationException::class);
});

it('rejects an employee from another laboratory than the rotation', function () {
    $lab = Laboratory::factory()->create();
    $otherLab = Laboratory::factory()->create();
    $employee = Employee::factory()->create(['laboratory_id' => $otherLab->id]);
    $position = Position::factory()->create(['laboratory_id' => $lab->id]);
    $schedule = PositionSchedule::factory()->create(['position_id' => $position->id]);
    $rotation = Rotation::factory()->create(['laboratory_id' => $lab->id]);
    $week = $rotation->weeks()->create(['week_number' => 1]);

    expect(fn () => app(RotationService::class)->setAssignment(
        $week, $employee, 1, false, $position, $schedule, rotationServiceAdmin()
    ))->toThrow(ValidationException::class);
});

it('rejects a position from another laboratory than the rotation', function () {
    $lab = Laboratory::factory()->create();
    $otherLab = Laboratory::factory()->create();
    $employee = Employee::factory()->create(['laboratory_id' => $lab->id]);
    $position = Position::factory()->create(['laboratory_id' => $otherLab->id]);
    $schedule = PositionSchedule::factory()->create(['position_id' => $position->id]);
    $rotation = Rotation::factory()->create(['laboratory_id' => $lab->id]);
    $week = $rotation->weeks()->create(['week_number' => 1]);

    expect(fn () => app(RotationService::class)->setAssignment(
        $week, $employee, 1, false, $position, $schedule, rotationServiceAdmin()
    ))->toThrow(ValidationException::class);
});

it('rejects an employee incompatible with the position profile (K7)', function () {
    $lab = Laboratory::factory()->create();
    $employee = Employee::factory()->create(['laboratory_id' => $lab->id]);
    $position = Position::factory()->create(['laboratory_id' => $lab->id]);
    $position->profiles()->attach(Profile::factory()->create()->id); // profil différent de celui de l'employé
    $schedule = PositionSchedule::factory()->create(['position_id' => $position->id]);
    $rotation = Rotation::factory()->create(['laboratory_id' => $lab->id]);
    $week = $rotation->weeks()->create(['week_number' => 1]);

    expect(fn () => app(RotationService::class)->setAssignment(
        $week, $employee, 1, false, $position, $schedule, rotationServiceAdmin()
    ))->toThrow(ValidationException::class);
});

it('rejects an employee missing a required skill for the position (K7)', function () {
    $lab = Laboratory::factory()->create();
    $employee = Employee::factory()->create(['laboratory_id' => $lab->id]);
    $position = Position::factory()->create(['laboratory_id' => $lab->id]);
    $position->profiles()->attach($employee->profile_id);
    $position->skills()->attach(Skill::factory()->create()->id, ['required_level' => null]);
    $schedule = PositionSchedule::factory()->create(['position_id' => $position->id]);
    $rotation = Rotation::factory()->create(['laboratory_id' => $lab->id]);
    $week = $rotation->weeks()->create(['week_number' => 1]);

    expect(fn () => app(RotationService::class)->setAssignment(
        $week, $employee, 1, false, $position, $schedule, rotationServiceAdmin()
    ))->toThrow(ValidationException::class);
});

it('sets a compatible work day assignment successfully', function () {
    $lab = Laboratory::factory()->create();
    $employee = Employee::factory()->create(['laboratory_id' => $lab->id]);
    $position = Position::factory()->create(['laboratory_id' => $lab->id]);
    $position->profiles()->attach($employee->profile_id);
    $schedule = PositionSchedule::factory()->create(['position_id' => $position->id]);
    $rotation = Rotation::factory()->create(['laboratory_id' => $lab->id]);
    $week = $rotation->weeks()->create(['week_number' => 1]);

    $assignment = app(RotationService::class)->setAssignment(
        $week, $employee, 2, false, $position, $schedule, rotationServiceAdmin()
    );

    expect($assignment->position_id)->toBe($position->id)
        ->and($assignment->position_schedule_id)->toBe($schedule->id)
        ->and($assignment->is_rest_day)->toBeFalse();
});

it('updates the same cell instead of creating a duplicate when set twice', function () {
    $lab = Laboratory::factory()->create();
    $employee = Employee::factory()->create(['laboratory_id' => $lab->id]);
    $rotation = Rotation::factory()->create(['laboratory_id' => $lab->id]);
    $week = $rotation->weeks()->create(['week_number' => 1]);

    app(RotationService::class)->setAssignment($week, $employee, 1, true, null, null, rotationServiceAdmin());
    app(RotationService::class)->setAssignment($week, $employee, 1, true, null, null, rotationServiceAdmin());

    expect(RotationAssignment::where('rotation_week_id', $week->id)->where('employee_id', $employee->id)->count())->toBe(1);
});

it('forbids a responsable_laboratoire from setting an assignment on a rotation of another laboratory', function () {
    $ownLab = Laboratory::factory()->create();
    $otherLab = Laboratory::factory()->create();
    $responsable = rotationServiceResponsableFor($ownLab);
    $employee = Employee::factory()->create(['laboratory_id' => $otherLab->id]);
    $rotation = Rotation::factory()->create(['laboratory_id' => $otherLab->id]);
    $week = $rotation->weeks()->create(['week_number' => 1]);

    expect(fn () => app(RotationService::class)->setAssignment(
        $week, $employee, 1, true, null, null, $responsable
    ))->toThrow(AuthorizationException::class);
});

it('removes an assignment', function () {
    $rotation = Rotation::factory()->create();
    $week = $rotation->weeks()->create(['week_number' => 1]);
    $assignment = RotationAssignment::factory()->create(['rotation_week_id' => $week->id]);

    app(RotationService::class)->removeAssignment($assignment, rotationServiceAdmin());

    expect(RotationAssignment::whereKey($assignment->id)->exists())->toBeFalse();
});

// --- resolveActiveWeekNumber() (exigences n°1 et n°6) ---

it('always resolves week 1 for a 1-week rotation', function () {
    $rotation = Rotation::factory()->create(['weeks_count' => 1, 'start_date' => '2026-09-01']);

    expect(app(RotationService::class)->resolveActiveWeekNumber($rotation, Carbon::parse('2026-09-01')))->toBe(1)
        ->and(app(RotationService::class)->resolveActiveWeekNumber($rotation, Carbon::parse('2026-10-15')))->toBe(1);
});

it('cycles through a 2-week rotation and wraps around', function () {
    $rotation = Rotation::factory()->create(['weeks_count' => 2, 'start_date' => '2026-09-01']);
    $service = app(RotationService::class);

    expect($service->resolveActiveWeekNumber($rotation, Carbon::parse('2026-09-01')))->toBe(1)
        ->and($service->resolveActiveWeekNumber($rotation, Carbon::parse('2026-09-05')))->toBe(1)
        ->and($service->resolveActiveWeekNumber($rotation, Carbon::parse('2026-09-08')))->toBe(2)
        ->and($service->resolveActiveWeekNumber($rotation, Carbon::parse('2026-09-15')))->toBe(1)
        ->and($service->resolveActiveWeekNumber($rotation, Carbon::parse('2026-09-22')))->toBe(2);
});

it('cycles through a 3-week rotation and wraps around', function () {
    $rotation = Rotation::factory()->create(['weeks_count' => 3, 'start_date' => '2026-09-01']);
    $service = app(RotationService::class);

    expect($service->resolveActiveWeekNumber($rotation, Carbon::parse('2026-09-01')))->toBe(1)
        ->and($service->resolveActiveWeekNumber($rotation, Carbon::parse('2026-09-08')))->toBe(2)
        ->and($service->resolveActiveWeekNumber($rotation, Carbon::parse('2026-09-15')))->toBe(3)
        ->and($service->resolveActiveWeekNumber($rotation, Carbon::parse('2026-09-22')))->toBe(1)
        ->and($service->resolveActiveWeekNumber($rotation, Carbon::parse('2026-09-29')))->toBe(2);
});
