<?php

use App\Models\Role;
use App\Models\Skill;
use App\Models\User;

function skillUserWithRole(?string $slug): User
{
    $user = User::factory()->create();

    if ($slug === null) {
        return $user;
    }

    $role = Role::query()->firstOrCreate(['slug' => $slug], ['name' => $slug]);

    return $user->assignRole($role);
}

it('allows an administrateur to manage skills', function () {
    $admin = skillUserWithRole(Role::ADMINISTRATEUR);
    $skill = Skill::factory()->create();

    expect($admin->can('viewAny', Skill::class))->toBeTrue()
        ->and($admin->can('create', Skill::class))->toBeTrue()
        ->and($admin->can('view', $skill))->toBeTrue()
        ->and($admin->can('update', $skill))->toBeTrue();
});

it('prevents a responsable_laboratoire from managing skills', function () {
    $responsable = skillUserWithRole(Role::RESPONSABLE_LABORATOIRE);
    $skill = Skill::factory()->create();

    expect($responsable->can('viewAny', Skill::class))->toBeFalse()
        ->and($responsable->can('create', Skill::class))->toBeFalse()
        ->and($responsable->can('update', $skill))->toBeFalse();
});

it('prevents an employe from managing skills', function () {
    $employe = skillUserWithRole(Role::EMPLOYE);
    $skill = Skill::factory()->create();

    expect($employe->can('viewAny', Skill::class))->toBeFalse()
        ->and($employe->can('update', $skill))->toBeFalse();
});

it('denies a user without any role', function () {
    $user = skillUserWithRole(null);
    $skill = Skill::factory()->create();

    expect($user->can('viewAny', Skill::class))->toBeFalse()
        ->and($user->can('view', $skill))->toBeFalse();
});
