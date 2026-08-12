<?php

use App\Livewire\Employees\Availabilities;
use App\Models\Employee;
use App\Models\EmployeeAvailability;
use App\Models\Laboratory;
use App\Models\Role;
use App\Models\User;
use Livewire\Livewire;

function availLwAdmin(): User
{
    $role = Role::query()->firstOrCreate(['slug' => Role::ADMINISTRATEUR], ['name' => Role::ADMINISTRATEUR]);

    return User::factory()->create()->assignRole($role);
}

function availLwResponsableFor(Laboratory $laboratory): User
{
    $role = Role::query()->firstOrCreate(['slug' => Role::RESPONSABLE_LABORATOIRE], ['name' => Role::RESPONSABLE_LABORATOIRE]);
    $user = User::factory()->create()->assignRole($role);

    Employee::factory()->create(['user_id' => $user->id, 'laboratory_id' => $laboratory->id]);

    return $user->fresh();
}

it('adds an availability entry to an employee as administrateur', function () {
    $employee = Employee::factory()->create();

    Livewire::actingAs(availLwAdmin())
        ->test(Availabilities::class, ['employee' => $employee])
        ->set('date', '2026-09-01')
        ->set('available', false)
        ->set('reason', 'Formation')
        ->call('addAvailability')
        ->assertHasNoErrors();

    expect($employee->availabilities()->count())->toBe(1);
});

it('rejects an end_time before the start_time', function () {
    $employee = Employee::factory()->create();

    Livewire::actingAs(availLwAdmin())
        ->test(Availabilities::class, ['employee' => $employee])
        ->set('date', '2026-09-01')
        ->set('start_time', '14:00')
        ->set('end_time', '10:00')
        ->set('available', true)
        ->call('addAvailability')
        ->assertHasErrors(['end_time']);
});

it('removes an availability entry', function () {
    $employee = Employee::factory()->create();
    $availability = EmployeeAvailability::factory()->create(['employee_id' => $employee->id]);

    Livewire::actingAs(availLwAdmin())
        ->test(Availabilities::class, ['employee' => $employee])
        ->call('removeAvailability', $availability->id);

    expect($employee->availabilities()->count())->toBe(0);
});

it('rule 9 — forbids a responsable_laboratoire from adding an availability for an employee of another laboratory, even via a direct Livewire call', function () {
    $ownLab = Laboratory::factory()->create();
    $otherLab = Laboratory::factory()->create();
    $responsable = availLwResponsableFor($ownLab);
    $employeeInOtherLab = Employee::factory()->create(['laboratory_id' => $otherLab->id]);

    Livewire::actingAs($responsable)
        ->test(Availabilities::class, ['employee' => $employeeInOtherLab])
        ->set('date', '2026-09-01')
        ->set('available', false)
        ->call('addAvailability')
        ->assertForbidden();
});

it('allows a responsable_laboratoire to add an availability for an employee of their own laboratory', function () {
    $lab = Laboratory::factory()->create();
    $responsable = availLwResponsableFor($lab);
    $employee = Employee::factory()->create(['laboratory_id' => $lab->id]);

    Livewire::actingAs($responsable)
        ->test(Availabilities::class, ['employee' => $employee])
        ->set('date', '2026-09-01')
        ->set('available', true)
        ->call('addAvailability')
        ->assertHasNoErrors();

    expect($employee->availabilities()->count())->toBe(1);
});
