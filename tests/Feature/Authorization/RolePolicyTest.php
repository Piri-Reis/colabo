<?php

use App\Models\Role;
use App\Models\User;

function makeUserWithRoleForRolePolicy(string $slug): User
{
    $role = Role::query()->firstOrCreate(['slug' => $slug], ['name' => $slug]);

    return User::factory()->create()->assignRole($role);
}

it('allows an administrateur to manage roles', function () {
    $admin = makeUserWithRoleForRolePolicy(Role::ADMINISTRATEUR);
    $role = Role::query()->firstOrCreate(['slug' => Role::EMPLOYE], ['name' => Role::EMPLOYE]);

    expect($admin->can('viewAny', Role::class))->toBeTrue()
        ->and($admin->can('create', Role::class))->toBeTrue()
        ->and($admin->can('view', $role))->toBeTrue()
        ->and($admin->can('update', $role))->toBeTrue()
        ->and($admin->can('delete', $role))->toBeTrue();
});

it('prevents a responsable_laboratoire from managing roles', function () {
    $responsable = makeUserWithRoleForRolePolicy(Role::RESPONSABLE_LABORATOIRE);
    $role = Role::query()->firstOrCreate(['slug' => Role::EMPLOYE], ['name' => Role::EMPLOYE]);

    expect($responsable->can('viewAny', Role::class))->toBeFalse()
        ->and($responsable->can('create', Role::class))->toBeFalse()
        ->and($responsable->can('view', $role))->toBeFalse()
        ->and($responsable->can('update', $role))->toBeFalse()
        ->and($responsable->can('delete', $role))->toBeFalse();
});

it('prevents an employe from managing roles', function () {
    $employe = makeUserWithRoleForRolePolicy(Role::EMPLOYE);
    $role = Role::query()->firstOrCreate(['slug' => Role::ADMINISTRATEUR], ['name' => Role::ADMINISTRATEUR]);

    expect($employe->can('viewAny', Role::class))->toBeFalse()
        ->and($employe->can('create', Role::class))->toBeFalse()
        ->and($employe->can('update', $role))->toBeFalse()
        ->and($employe->can('delete', $role))->toBeFalse();
});
