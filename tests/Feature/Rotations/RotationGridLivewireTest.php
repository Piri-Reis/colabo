<?php

use App\Livewire\Rotations\Grid;
use App\Models\Employee;
use App\Models\Laboratory;
use App\Models\Position;
use App\Models\PositionSchedule;
use App\Models\Role;
use App\Models\Rotation;
use App\Models\RotationAssignment;
use App\Models\User;
use Livewire\Livewire;

function gridLwAdmin(): User
{
    $role = Role::query()->firstOrCreate(['slug' => Role::ADMINISTRATEUR], ['name' => Role::ADMINISTRATEUR]);

    return User::factory()->create()->assignRole($role);
}

function gridLwResponsableFor(Laboratory $laboratory): User
{
    $role = Role::query()->firstOrCreate(['slug' => Role::RESPONSABLE_LABORATOIRE], ['name' => Role::RESPONSABLE_LABORATOIRE]);
    $user = User::factory()->create()->assignRole($role);

    Employee::factory()->create(['user_id' => $user->id, 'laboratory_id' => $laboratory->id]);

    return $user->fresh();
}

it('sets a rest day cell as administrateur', function () {
    $lab = Laboratory::factory()->create();
    $employee = Employee::factory()->create(['laboratory_id' => $lab->id]);
    $rotation = Rotation::factory()->create(['laboratory_id' => $lab->id]);
    $week = $rotation->weeks()->create(['week_number' => 1]);

    Livewire::actingAs(gridLwAdmin())
        ->test(Grid::class, ['rotation' => $rotation])
        ->set('employee_id', $employee->id)
        ->set('rotation_week_id', $week->id)
        ->set('day_of_week', 1)
        ->set('is_rest_day', true)
        ->call('setAssignment')
        ->assertHasNoErrors();

    expect(RotationAssignment::where('employee_id', $employee->id)->where('is_rest_day', true)->exists())->toBeTrue();
});

it('sets a work day cell with a compatible employee', function () {
    $lab = Laboratory::factory()->create();
    $employee = Employee::factory()->create(['laboratory_id' => $lab->id]);
    $position = Position::factory()->create(['laboratory_id' => $lab->id]);
    $position->profiles()->attach($employee->profile_id);
    $schedule = PositionSchedule::factory()->create(['position_id' => $position->id]);
    $rotation = Rotation::factory()->create(['laboratory_id' => $lab->id]);
    $week = $rotation->weeks()->create(['week_number' => 1]);

    Livewire::actingAs(gridLwAdmin())
        ->test(Grid::class, ['rotation' => $rotation])
        ->set('employee_id', $employee->id)
        ->set('rotation_week_id', $week->id)
        ->set('day_of_week', 1)
        ->set('is_rest_day', false)
        ->set('position_id', $position->id)
        ->set('position_schedule_id', $schedule->id)
        ->call('setAssignment')
        ->assertHasNoErrors();

    $assignment = RotationAssignment::where('employee_id', $employee->id)->firstOrFail();
    expect($assignment->position_id)->toBe($position->id);
});

it('surfaces the service validation error when the employee is incompatible with the position', function () {
    $lab = Laboratory::factory()->create();
    $employee = Employee::factory()->create(['laboratory_id' => $lab->id]);
    $position = Position::factory()->create(['laboratory_id' => $lab->id]); // aucun profil attaché
    $schedule = PositionSchedule::factory()->create(['position_id' => $position->id]);
    $rotation = Rotation::factory()->create(['laboratory_id' => $lab->id]);
    $week = $rotation->weeks()->create(['week_number' => 1]);

    Livewire::actingAs(gridLwAdmin())
        ->test(Grid::class, ['rotation' => $rotation])
        ->set('employee_id', $employee->id)
        ->set('rotation_week_id', $week->id)
        ->set('day_of_week', 1)
        ->set('is_rest_day', false)
        ->set('position_id', $position->id)
        ->set('position_schedule_id', $schedule->id)
        ->call('setAssignment')
        ->assertHasErrors(['position_id']);
});

it('removes an assignment', function () {
    $rotation = Rotation::factory()->create();
    $week = $rotation->weeks()->create(['week_number' => 1]);
    $assignment = RotationAssignment::factory()->create(['rotation_week_id' => $week->id]);

    Livewire::actingAs(gridLwAdmin())
        ->test(Grid::class, ['rotation' => $rotation])
        ->call('removeAssignment', $assignment->id);

    expect(RotationAssignment::whereKey($assignment->id)->exists())->toBeFalse();
});

it('rule 9 — forbids a responsable_laboratoire from setting a cell on a rotation of another laboratory, even via a direct Livewire call', function () {
    $ownLab = Laboratory::factory()->create();
    $otherLab = Laboratory::factory()->create();
    $responsable = gridLwResponsableFor($ownLab);
    $employee = Employee::factory()->create(['laboratory_id' => $otherLab->id]);
    $rotation = Rotation::factory()->create(['laboratory_id' => $otherLab->id]);
    $week = $rotation->weeks()->create(['week_number' => 1]);

    Livewire::actingAs($responsable)
        ->test(Grid::class, ['rotation' => $rotation])
        ->set('employee_id', $employee->id)
        ->set('rotation_week_id', $week->id)
        ->set('day_of_week', 1)
        ->set('is_rest_day', true)
        ->call('setAssignment')
        ->assertForbidden();
});

it('allows a responsable_laboratoire to set a cell on a rotation of their own laboratory', function () {
    $lab = Laboratory::factory()->create();
    $responsable = gridLwResponsableFor($lab);
    $employee = Employee::factory()->create(['laboratory_id' => $lab->id]);
    $rotation = Rotation::factory()->create(['laboratory_id' => $lab->id]);
    $week = $rotation->weeks()->create(['week_number' => 1]);

    Livewire::actingAs($responsable)
        ->test(Grid::class, ['rotation' => $rotation])
        ->set('employee_id', $employee->id)
        ->set('rotation_week_id', $week->id)
        ->set('day_of_week', 1)
        ->set('is_rest_day', true)
        ->call('setAssignment')
        ->assertHasNoErrors();

    expect(RotationAssignment::where('employee_id', $employee->id)->exists())->toBeTrue();
});
