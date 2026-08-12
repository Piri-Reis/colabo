<?php

use App\Models\Employee;
use App\Models\EmployeeAvailability;

it('belongs to an employee', function () {
    $employee = Employee::factory()->create();
    $availability = EmployeeAvailability::factory()->create(['employee_id' => $employee->id]);

    expect($availability->employee->is($employee))->toBeTrue();
});

it('allows start_time and end_time to be null for a whole-day entry', function () {
    $availability = EmployeeAvailability::factory()->create([
        'start_time' => null,
        'end_time' => null,
    ]);

    expect($availability->start_time)->toBeNull()
        ->and($availability->end_time)->toBeNull();
});

it('casts date and available correctly', function () {
    $availability = EmployeeAvailability::factory()->create([
        'date' => '2026-09-01',
        'available' => 0,
    ]);

    expect($availability->date->toDateString())->toBe('2026-09-01')
        ->and($availability->available)->toBeFalse();
});

it('cascades deletion when the employee is deleted', function () {
    $employee = Employee::factory()->create();
    EmployeeAvailability::factory()->create(['employee_id' => $employee->id]);

    $employeeId = $employee->id;
    $employee->delete();

    expect(EmployeeAvailability::where('employee_id', $employeeId)->count())->toBe(0);
});

it('allows the reason to be null', function () {
    $availability = EmployeeAvailability::factory()->create(['reason' => null]);

    expect($availability->reason)->toBeNull();
});
