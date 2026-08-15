<?php

use App\Models\Employee;
use App\Models\Rotation;
use App\Models\RotationAssignment;
use App\Models\RotationWeek;
use App\Services\Planning\RotationProjector;
use Illuminate\Support\Carbon;

it('projects the assignments of the active week for the requested day of week', function () {
    $rotation = Rotation::factory()->create(['weeks_count' => 2, 'start_date' => '2026-09-01']);
    $week1 = RotationWeek::factory()->create(['rotation_id' => $rotation->id, 'week_number' => 1]);
    $week2 = RotationWeek::factory()->create(['rotation_id' => $rotation->id, 'week_number' => 2]);
    $employee = Employee::factory()->create(['laboratory_id' => $rotation->laboratory_id]);

    RotationAssignment::factory()->create(['rotation_week_id' => $week1->id, 'employee_id' => $employee->id, 'day_of_week' => 2]);
    RotationAssignment::factory()->create(['rotation_week_id' => $week2->id, 'employee_id' => $employee->id, 'day_of_week' => 2]);

    $projector = app(RotationProjector::class);

    // 2026-09-01 est un mardi (day_of_week=2), semaine 1 du cycle.
    $week1Result = $projector->assignmentsFor($rotation, Carbon::parse('2026-09-01'));
    // Une semaine plus tard : semaine 2 du cycle.
    $week2Result = $projector->assignmentsFor($rotation, Carbon::parse('2026-09-08'));

    expect($week1Result)->toHaveCount(1)
        ->and($week1Result->first()->rotation_week_id)->toBe($week1->id)
        ->and($week2Result)->toHaveCount(1)
        ->and($week2Result->first()->rotation_week_id)->toBe($week2->id);
});

it('returns an empty collection for a day with no rotation assignment', function () {
    $rotation = Rotation::factory()->create(['weeks_count' => 1, 'start_date' => '2026-09-01']);
    RotationWeek::factory()->create(['rotation_id' => $rotation->id, 'week_number' => 1]);

    $result = app(RotationProjector::class)->assignmentsFor($rotation, Carbon::parse('2026-09-01'));

    expect($result)->toHaveCount(0);
});

it('orders projected assignments deterministically by employee_id', function () {
    $rotation = Rotation::factory()->create(['weeks_count' => 1, 'start_date' => '2026-09-01']);
    $week = RotationWeek::factory()->create(['rotation_id' => $rotation->id, 'week_number' => 1]);
    $employeeB = Employee::factory()->create(['laboratory_id' => $rotation->laboratory_id]);
    $employeeA = Employee::factory()->create(['laboratory_id' => $rotation->laboratory_id]);

    RotationAssignment::factory()->create(['rotation_week_id' => $week->id, 'employee_id' => $employeeB->id, 'day_of_week' => 2]);
    RotationAssignment::factory()->create(['rotation_week_id' => $week->id, 'employee_id' => $employeeA->id, 'day_of_week' => 2]);

    $result = app(RotationProjector::class)->assignmentsFor($rotation, Carbon::parse('2026-09-01'));

    expect($result->pluck('employee_id')->all())->toBe(
        collect([$employeeA->id, $employeeB->id])->sort()->values()->all()
    );
});
