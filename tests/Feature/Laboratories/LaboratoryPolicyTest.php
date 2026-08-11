<?php

use App\Models\Employee;
use App\Models\Laboratory;
use App\Models\Role;
use App\Models\User;

function labUserWithRole(string $slug): User
{
    $role = Role::query()->firstOrCreate(['slug' => $slug], ['name' => $slug]);

    return User::factory()->create()->assignRole($role);
}

function labResponsableFor(Laboratory $laboratory): User
{
    $role = Role::query()->firstOrCreate(['slug' => Role::RESPONSABLE_LABORATOIRE], ['name' => Role::RESPONSABLE_LABORATOIRE]);
    $user = User::factory()->create()->assignRole($role);

    Employee::factory()->create(['user_id' => $user->id, 'laboratory_id' => $laboratory->id]);

    return $user->fresh();
}

it('allows an administrateur to view, create and update laboratories', function () {
    $admin = labUserWithRole(Role::ADMINISTRATEUR);
    $laboratory = Laboratory::factory()->create();

    expect($admin->can('viewAny', Laboratory::class))->toBeTrue()
        ->and($admin->can('create', Laboratory::class))->toBeTrue()
        ->and($admin->can('view', $laboratory))->toBeTrue()
        ->and($admin->can('update', $laboratory))->toBeTrue();
});

it('prevents a responsable_laboratoire not linked to any employee from viewing or managing laboratories', function () {
    $responsable = labUserWithRole(Role::RESPONSABLE_LABORATOIRE);
    $laboratory = Laboratory::factory()->create();

    expect($responsable->can('viewAny', Laboratory::class))->toBeFalse()
        ->and($responsable->can('create', Laboratory::class))->toBeFalse()
        ->and($responsable->can('view', $laboratory))->toBeFalse()
        ->and($responsable->can('update', $laboratory))->toBeFalse();
});

it('allows a responsable_laboratoire to view their own laboratory now that the Employee link exists', function () {
    $ownLab = Laboratory::factory()->create();
    $responsable = labResponsableFor($ownLab);

    expect($responsable->can('view', $ownLab))->toBeTrue();
});

it('still denies a responsable_laboratoire viewing a laboratory that is not their own', function () {
    $ownLab = Laboratory::factory()->create();
    $otherLab = Laboratory::factory()->create();
    $responsable = labResponsableFor($ownLab);

    expect($responsable->can('view', $otherLab))->toBeFalse();
});

it('still denies a responsable_laboratoire from creating or updating laboratories, even their own', function () {
    $ownLab = Laboratory::factory()->create();
    $responsable = labResponsableFor($ownLab);

    expect($responsable->can('create', Laboratory::class))->toBeFalse()
        ->and($responsable->can('update', $ownLab))->toBeFalse();
});

it('prevents an employe from managing laboratories', function () {
    $employe = labUserWithRole(Role::EMPLOYE);
    $laboratory = Laboratory::factory()->create();

    expect($employe->can('viewAny', Laboratory::class))->toBeFalse()
        ->and($employe->can('view', $laboratory))->toBeFalse()
        ->and($employe->can('update', $laboratory))->toBeFalse();
});

it('prevents a user without any role from managing laboratories', function () {
    $user = User::factory()->create();
    $laboratory = Laboratory::factory()->create();

    expect($user->can('viewAny', Laboratory::class))->toBeFalse()
        ->and($user->can('view', $laboratory))->toBeFalse();
});
