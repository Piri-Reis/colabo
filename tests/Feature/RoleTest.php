<?php

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\QueryException;

it('seeds the three initial roles', function () {
    $this->seed(RoleSeeder::class);

    expect(Role::query()->pluck('slug')->all())->toEqualCanonicalizing([
        Role::ADMINISTRATEUR,
        Role::RESPONSABLE_LABORATOIRE,
        Role::EMPLOYE,
    ]);
});

it('is idempotent when seeded twice', function () {
    $this->seed(RoleSeeder::class);
    $this->seed(RoleSeeder::class);

    expect(Role::query()->count())->toBe(3);
});

it('allows a user to be assigned a role', function () {
    $role = Role::query()->create([
        'name' => 'Administrateur',
        'slug' => Role::ADMINISTRATEUR,
    ]);

    $user = User::factory()->create()->assignRole($role);

    expect($user->fresh()->role->slug)->toBe(Role::ADMINISTRATEUR)
        ->and($user->hasRole(Role::ADMINISTRATEUR))->toBeTrue()
        ->and($user->isAdministrateur())->toBeTrue()
        ->and($user->isResponsableLaboratoire())->toBeFalse();
});

it('lists the users belonging to a role', function () {
    $role = Role::query()->create([
        'name' => 'Employé',
        'slug' => Role::EMPLOYE,
    ]);

    User::factory()->create()->assignRole($role);
    User::factory()->create()->assignRole($role);

    expect($role->users()->count())->toBe(2);
});

it('has no role by default', function () {
    $user = User::factory()->create();

    expect($user->role)->toBeNull()
        ->and($user->hasRole(Role::ADMINISTRATEUR))->toBeFalse();
});

it('cannot delete a role still assigned to users', function () {
    $role = Role::query()->create([
        'name' => 'Administrateur',
        'slug' => Role::ADMINISTRATEUR,
    ]);

    User::factory()->create()->assignRole($role);

    expect(fn () => $role->delete())->toThrow(QueryException::class);
});
