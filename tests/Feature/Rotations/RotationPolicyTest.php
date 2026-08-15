<?php

use App\Models\Employee;
use App\Models\Laboratory;
use App\Models\Role;
use App\Models\Rotation;
use App\Models\User;

function rotationPolicyUserWithRole(?string $slug): User
{
    $user = User::factory()->create();

    if ($slug === null) {
        return $user;
    }

    $role = Role::query()->firstOrCreate(['slug' => $slug], ['name' => $slug]);

    return $user->assignRole($role);
}

it('allows an administrateur to manage any rotation', function () {
    $admin = rotationPolicyUserWithRole(Role::ADMINISTRATEUR);
    $rotation = Rotation::factory()->create();

    expect($admin->can('viewAny', Rotation::class))->toBeTrue()
        ->and($admin->can('create', Rotation::class))->toBeTrue()
        ->and($admin->can('view', $rotation))->toBeTrue()
        ->and($admin->can('update', $rotation))->toBeTrue();
});

it('allows a responsable_laboratoire to manage rotations of their own laboratory only', function () {
    $lab = Laboratory::factory()->create();
    $otherLab = Laboratory::factory()->create();

    $role = Role::query()->firstOrCreate(['slug' => Role::RESPONSABLE_LABORATOIRE], ['name' => Role::RESPONSABLE_LABORATOIRE]);
    $responsable = User::factory()->create()->assignRole($role);
    Employee::factory()->create(['user_id' => $responsable->id, 'laboratory_id' => $lab->id]);
    $responsable = $responsable->fresh();

    $ownRotation = Rotation::factory()->create(['laboratory_id' => $lab->id]);
    $otherRotation = Rotation::factory()->create(['laboratory_id' => $otherLab->id]);

    expect($responsable->can('viewAny', Rotation::class))->toBeTrue()
        ->and($responsable->can('create', Rotation::class))->toBeTrue()
        ->and($responsable->can('view', $ownRotation))->toBeTrue()
        ->and($responsable->can('update', $ownRotation))->toBeTrue()
        ->and($responsable->can('view', $otherRotation))->toBeFalse()
        ->and($responsable->can('update', $otherRotation))->toBeFalse();
});

it('denies an employe any access to rotation management (K5)', function () {
    $employe = rotationPolicyUserWithRole(Role::EMPLOYE);
    $rotation = Rotation::factory()->create();

    expect($employe->can('viewAny', Rotation::class))->toBeFalse()
        ->and($employe->can('create', Rotation::class))->toBeFalse()
        ->and($employe->can('view', $rotation))->toBeFalse()
        ->and($employe->can('update', $rotation))->toBeFalse();
});

it('denies a user without any role', function () {
    $user = rotationPolicyUserWithRole(null);
    $rotation = Rotation::factory()->create();

    expect($user->can('viewAny', Rotation::class))->toBeFalse()
        ->and($user->can('view', $rotation))->toBeFalse();
});
