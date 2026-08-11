<?php

use App\Models\Employee;
use App\Models\Laboratory;
use App\Models\Role;
use App\Models\User;

function policyAdmin(): User
{
    $role = Role::query()->firstOrCreate(['slug' => Role::ADMINISTRATEUR], ['name' => Role::ADMINISTRATEUR]);

    return User::factory()->create()->assignRole($role);
}

function policyResponsableFor(Laboratory $laboratory): User
{
    $role = Role::query()->firstOrCreate(['slug' => Role::RESPONSABLE_LABORATOIRE], ['name' => Role::RESPONSABLE_LABORATOIRE]);
    $user = User::factory()->create()->assignRole($role);

    Employee::factory()->create(['user_id' => $user->id, 'laboratory_id' => $laboratory->id]);

    return $user->fresh();
}

function policyEmployeUser(): array
{
    $role = Role::query()->firstOrCreate(['slug' => Role::EMPLOYE], ['name' => Role::EMPLOYE]);
    $user = User::factory()->create()->assignRole($role);
    $employee = Employee::factory()->create(['user_id' => $user->id]);

    return [$user->fresh(), $employee];
}

it('allows an administrateur full access to every employee', function () {
    $admin = policyAdmin();
    $employee = Employee::factory()->create();

    expect($admin->can('viewAny', Employee::class))->toBeTrue()
        ->and($admin->can('create', Employee::class))->toBeTrue()
        ->and($admin->can('view', $employee))->toBeTrue()
        ->and($admin->can('update', $employee))->toBeTrue()
        ->and($admin->can('linkUserAccount', $employee))->toBeTrue()
        ->and($admin->can('unlinkUserAccount', $employee))->toBeTrue();
});

it('allows a responsable_laboratoire to view and update employees of their own laboratory', function () {
    $lab = Laboratory::factory()->create();
    $responsable = policyResponsableFor($lab);
    $ownEmployee = Employee::factory()->create(['laboratory_id' => $lab->id]);

    expect($responsable->can('viewAny', Employee::class))->toBeTrue()
        ->and($responsable->can('create', Employee::class))->toBeTrue()
        ->and($responsable->can('view', $ownEmployee))->toBeTrue()
        ->and($responsable->can('update', $ownEmployee))->toBeTrue();
});

it('rule 9 — denies a responsable_laboratoire access to employees of another laboratory', function () {
    $ownLab = Laboratory::factory()->create();
    $otherLab = Laboratory::factory()->create();
    $responsable = policyResponsableFor($ownLab);
    $employeeInOtherLab = Employee::factory()->create(['laboratory_id' => $otherLab->id]);

    expect($responsable->can('view', $employeeInOtherLab))->toBeFalse()
        ->and($responsable->can('update', $employeeInOtherLab))->toBeFalse();
});

it('never allows a responsable_laboratoire to link or unlink a user account', function () {
    $lab = Laboratory::factory()->create();
    $responsable = policyResponsableFor($lab);
    $ownEmployee = Employee::factory()->create(['laboratory_id' => $lab->id]);

    expect($responsable->can('linkUserAccount', $ownEmployee))->toBeFalse()
        ->and($responsable->can('unlinkUserAccount', $ownEmployee))->toBeFalse();
});

it('rule 10 — an employe can only view their own record', function () {
    [$employe, $ownEmployeeRecord] = policyEmployeUser();
    $otherEmployee = Employee::factory()->create();

    expect($employe->can('view', $ownEmployeeRecord))->toBeTrue()
        ->and($employe->can('view', $otherEmployee))->toBeFalse()
        ->and($employe->can('viewAny', Employee::class))->toBeFalse()
        ->and($employe->can('create', Employee::class))->toBeFalse()
        ->and($employe->can('update', $ownEmployeeRecord))->toBeFalse();
});

it('rule 11 — a user without any role has no permission at all', function () {
    $user = User::factory()->create();
    $employee = Employee::factory()->create();

    expect($user->can('viewAny', Employee::class))->toBeFalse()
        ->and($user->can('create', Employee::class))->toBeFalse()
        ->and($user->can('view', $employee))->toBeFalse()
        ->and($user->can('update', $employee))->toBeFalse()
        ->and($user->can('linkUserAccount', $employee))->toBeFalse();
});

it('denies access to a responsable_laboratoire not yet linked to any employee', function () {
    $role = Role::query()->firstOrCreate(['slug' => Role::RESPONSABLE_LABORATOIRE], ['name' => Role::RESPONSABLE_LABORATOIRE]);
    $responsable = User::factory()->create()->assignRole($role);
    $employee = Employee::factory()->create();

    expect($responsable->can('view', $employee))->toBeFalse()
        ->and($responsable->can('update', $employee))->toBeFalse();
});
