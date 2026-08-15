<?php

use App\Models\Employee;
use App\Models\Laboratory;
use App\Models\Position;
use App\Models\PositionSchedule;
use App\Models\Rotation;
use App\Models\RotationAssignment;
use App\Models\RotationWeek;
use Illuminate\Database\QueryException;

it('belongs to a laboratory', function () {
    $laboratory = Laboratory::factory()->create();
    $rotation = Rotation::factory()->create(['laboratory_id' => $laboratory->id]);

    expect($rotation->laboratory->is($laboratory))->toBeTrue();
});

it('casts weeks_count, start_date and active correctly', function () {
    $rotation = Rotation::factory()->create([
        'weeks_count' => 3,
        'start_date' => '2026-09-01',
        'active' => 1,
    ]);

    expect($rotation->weeks_count)->toBe(3)
        ->and($rotation->start_date->toDateString())->toBe('2026-09-01')
        ->and($rotation->active)->toBeTrue();
});

it('allows the description to be null', function () {
    $rotation = Rotation::factory()->create(['description' => null]);

    expect($rotation->description)->toBeNull();
});

it('has many weeks', function () {
    $rotation = Rotation::factory()->create();
    RotationWeek::factory()->count(3)->sequence(
        ['week_number' => 1],
        ['week_number' => 2],
        ['week_number' => 3],
    )->create(['rotation_id' => $rotation->id]);

    expect($rotation->weeks)->toHaveCount(3);
});

it('enforces a unique week_number per rotation', function () {
    $rotation = Rotation::factory()->create();
    RotationWeek::factory()->create(['rotation_id' => $rotation->id, 'week_number' => 1]);

    expect(fn () => RotationWeek::factory()->create(['rotation_id' => $rotation->id, 'week_number' => 1]))
        ->toThrow(QueryException::class);
});

it('reaches assignments through weeks via hasManyThrough', function () {
    $rotation = Rotation::factory()->create();
    $week = RotationWeek::factory()->create(['rotation_id' => $rotation->id, 'week_number' => 1]);
    RotationAssignment::factory()->create(['rotation_week_id' => $week->id]);

    expect($rotation->assignments)->toHaveCount(1);
});

it('cascades deletion of weeks when the rotation is deleted', function () {
    $rotation = Rotation::factory()->create();
    RotationWeek::factory()->create(['rotation_id' => $rotation->id, 'week_number' => 1]);

    $rotationId = $rotation->id;
    $rotation->delete();

    expect(RotationWeek::where('rotation_id', $rotationId)->count())->toBe(0);
});

it('cascades deletion of assignments when the week is deleted', function () {
    $week = RotationWeek::factory()->create();
    RotationAssignment::factory()->create(['rotation_week_id' => $week->id]);

    $weekId = $week->id;
    $week->delete();

    expect(RotationAssignment::where('rotation_week_id', $weekId)->count())->toBe(0);
});

it('cascades deletion of assignments when the employee is deleted', function () {
    $employee = Employee::factory()->create();
    RotationAssignment::factory()->create(['employee_id' => $employee->id]);

    $employeeId = $employee->id;
    $employee->delete();

    expect(RotationAssignment::where('employee_id', $employeeId)->count())->toBe(0);
});

it('casts day_of_week and is_rest_day on assignments', function () {
    $assignment = RotationAssignment::factory()->create(['day_of_week' => 3, 'is_rest_day' => 1]);

    expect($assignment->day_of_week)->toBe(3)
        ->and($assignment->is_rest_day)->toBeTrue();
});

it('allows position_id and position_schedule_id to be null on a rest day', function () {
    $assignment = RotationAssignment::factory()->create([
        'position_id' => null,
        'position_schedule_id' => null,
        'is_rest_day' => true,
    ]);

    expect($assignment->position_id)->toBeNull()
        ->and($assignment->position_schedule_id)->toBeNull();
});

it('allows an assignment to reference a position and a schedule for a work day', function () {
    $position = Position::factory()->create();
    $schedule = PositionSchedule::factory()->create(['position_id' => $position->id]);

    $assignment = RotationAssignment::factory()->create([
        'position_id' => $position->id,
        'position_schedule_id' => $schedule->id,
        'is_rest_day' => false,
    ]);

    expect($assignment->position->is($position))->toBeTrue()
        ->and($assignment->positionSchedule->is($schedule))->toBeTrue();
});

it('enforces a single assignment per employee/week/day', function () {
    $week = RotationWeek::factory()->create();
    $employee = Employee::factory()->create();

    RotationAssignment::factory()->create([
        'rotation_week_id' => $week->id,
        'employee_id' => $employee->id,
        'day_of_week' => 1,
    ]);

    expect(fn () => RotationAssignment::factory()->create([
        'rotation_week_id' => $week->id,
        'employee_id' => $employee->id,
        'day_of_week' => 1,
    ]))->toThrow(QueryException::class);
});
