<?php

use App\Models\Absence;
use App\Models\Employee;

it('belongs to an employee', function () {
    $employee = Employee::factory()->create();
    $absence = Absence::factory()->create(['employee_id' => $employee->id]);

    expect($absence->employee->is($employee))->toBeTrue();
});

it('casts start_datetime and end_datetime to dates', function () {
    $absence = Absence::factory()->create([
        'start_datetime' => '2026-09-01 09:00:00',
        'end_datetime' => '2026-09-05 18:00:00',
    ]);

    expect($absence->start_datetime->toDateTimeString())->toBe('2026-09-01 09:00:00')
        ->and($absence->end_datetime->toDateTimeString())->toBe('2026-09-05 18:00:00');
});

it('allows the comment to be null', function () {
    $absence = Absence::factory()->create(['comment' => null]);

    expect($absence->comment)->toBeNull();
});

it('cascades deletion when the employee is deleted', function () {
    $employee = Employee::factory()->create();
    Absence::factory()->create(['employee_id' => $employee->id]);

    $employeeId = $employee->id;
    $employee->delete();

    expect(Absence::where('employee_id', $employeeId)->count())->toBe(0);
});

it('scopeActive only returns demande and valide statuses', function () {
    $employee = Employee::factory()->create();
    Absence::factory()->create(['employee_id' => $employee->id, 'status' => Absence::STATUS_VALIDE]);
    Absence::factory()->create(['employee_id' => $employee->id, 'status' => Absence::STATUS_DEMANDE]);
    Absence::factory()->create(['employee_id' => $employee->id, 'status' => Absence::STATUS_REFUSE]);
    Absence::factory()->create(['employee_id' => $employee->id, 'status' => Absence::STATUS_ANNULE]);

    expect(Absence::query()->active()->count())->toBe(2);
});

it('scopeOverlapping detects a date range intersection', function () {
    $employee = Employee::factory()->create();
    Absence::factory()->create([
        'employee_id' => $employee->id,
        'start_datetime' => '2026-09-10 00:00:00',
        'end_datetime' => '2026-09-15 00:00:00',
    ]);

    expect(Absence::query()->overlapping('2026-09-14 00:00:00', '2026-09-20 00:00:00')->count())->toBe(1)
        ->and(Absence::query()->overlapping('2026-09-20 00:00:00', '2026-09-25 00:00:00')->count())->toBe(0);
});
