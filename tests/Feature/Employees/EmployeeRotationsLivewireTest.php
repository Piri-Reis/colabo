<?php

use App\Livewire\Employees\Rotations;
use App\Models\Employee;
use App\Models\Position;
use App\Models\PositionSchedule;
use App\Models\Role;
use App\Models\Rotation;
use App\Models\RotationAssignment;
use App\Models\User;
use Livewire\Livewire;

it('lets an employe view their own rotation assignments on their employee record (K5)', function () {
    $role = Role::query()->firstOrCreate(['slug' => Role::EMPLOYE], ['name' => Role::EMPLOYE]);
    $employeUser = User::factory()->create()->assignRole($role);
    $employee = Employee::factory()->create(['user_id' => $employeUser->id]);

    $position = Position::factory()->create(['laboratory_id' => $employee->laboratory_id]);
    $schedule = PositionSchedule::factory()->create(['position_id' => $position->id]);
    $rotation = Rotation::factory()->create(['laboratory_id' => $employee->laboratory_id, 'active' => true]);
    $week = $rotation->weeks()->create(['week_number' => 1]);
    RotationAssignment::factory()->create([
        'rotation_week_id' => $week->id,
        'employee_id' => $employee->id,
        'day_of_week' => 1,
        'position_id' => $position->id,
        'position_schedule_id' => $schedule->id,
        'is_rest_day' => false,
    ]);

    Livewire::actingAs($employeUser->fresh())
        ->test(Rotations::class, ['employee' => $employee])
        ->assertOk()
        ->assertViewHas('assignments', fn ($assignments) => $assignments->count() === 1);
});

it('only shows assignments from active rotations', function () {
    $employee = Employee::factory()->create();
    $rotation = Rotation::factory()->create(['laboratory_id' => $employee->laboratory_id, 'active' => false]);
    $week = $rotation->weeks()->create(['week_number' => 1]);
    RotationAssignment::factory()->create([
        'rotation_week_id' => $week->id,
        'employee_id' => $employee->id,
        'day_of_week' => 1,
        'is_rest_day' => true,
    ]);

    $role = Role::query()->firstOrCreate(['slug' => Role::ADMINISTRATEUR], ['name' => Role::ADMINISTRATEUR]);
    $admin = User::factory()->create()->assignRole($role);

    Livewire::actingAs($admin)
        ->test(Rotations::class, ['employee' => $employee])
        ->assertViewHas('assignments', fn ($assignments) => $assignments->count() === 0);
});

it('has no write action exposed on the read-only panel', function () {
    expect(method_exists(Rotations::class, 'setAssignment'))->toBeFalse()
        ->and(method_exists(Rotations::class, 'removeAssignment'))->toBeFalse();
});
