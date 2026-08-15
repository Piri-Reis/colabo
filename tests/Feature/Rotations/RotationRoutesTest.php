<?php

use App\Models\Employee;
use App\Models\Laboratory;
use App\Models\Role;
use App\Models\Rotation;
use App\Models\User;

function routesRotAdmin(): User
{
    $role = Role::query()->firstOrCreate(['slug' => Role::ADMINISTRATEUR], ['name' => Role::ADMINISTRATEUR]);

    return User::factory()->create()->assignRole($role);
}

function routesRotResponsableFor(Laboratory $laboratory): User
{
    $role = Role::query()->firstOrCreate(['slug' => Role::RESPONSABLE_LABORATOIRE], ['name' => Role::RESPONSABLE_LABORATOIRE]);
    $user = User::factory()->create()->assignRole($role);

    Employee::factory()->create(['user_id' => $user->id, 'laboratory_id' => $laboratory->id]);

    return $user->fresh();
}

it('renders the rotations index page', function () {
    Rotation::factory()->create();

    $this->actingAs(routesRotAdmin())
        ->get(route('rotations.index'))
        ->assertOk();
});

it('renders the rotation creation page', function () {
    $this->actingAs(routesRotAdmin())
        ->get(route('rotations.create'))
        ->assertOk();
});

it('renders the rotation show page with its grid section', function () {
    $rotation = Rotation::factory()->create();
    $rotation->weeks()->create(['week_number' => 1]);

    $this->actingAs(routesRotAdmin())
        ->get(route('rotations.show', $rotation))
        ->assertOk()
        ->assertSee($rotation->name);
});

it('renders the rotation edit page', function () {
    $rotation = Rotation::factory()->create();

    $this->actingAs(routesRotAdmin())
        ->get(route('rotations.edit', $rotation))
        ->assertOk();
});

it('redirects guests to the login page for every rotation route', function () {
    $rotation = Rotation::factory()->create();

    $this->get(route('rotations.index'))->assertRedirect(route('login'));
    $this->get(route('rotations.create'))->assertRedirect(route('login'));
    $this->get(route('rotations.show', $rotation))->assertRedirect(route('login'));
});

it('rule 9 — a responsable_laboratoire gets a 403 when directly opening the URL of a rotation from another laboratory', function () {
    $ownLab = Laboratory::factory()->create();
    $otherLab = Laboratory::factory()->create();
    $responsable = routesRotResponsableFor($ownLab);
    $rotationInOtherLab = Rotation::factory()->create(['laboratory_id' => $otherLab->id]);

    $this->actingAs($responsable)
        ->get(route('rotations.show', $rotationInOtherLab))
        ->assertForbidden();

    $this->actingAs($responsable)
        ->get(route('rotations.edit', $rotationInOtherLab))
        ->assertForbidden();
});

it('rule 6 — a responsable_laboratoire can open the show and edit URLs of a rotation from their own laboratory', function () {
    $ownLab = Laboratory::factory()->create();
    $responsable = routesRotResponsableFor($ownLab);
    $rotation = Rotation::factory()->create(['laboratory_id' => $ownLab->id]);

    $this->actingAs($responsable)
        ->get(route('rotations.show', $rotation))
        ->assertOk();

    $this->actingAs($responsable)
        ->get(route('rotations.edit', $rotation))
        ->assertOk();
});

it('an employe gets a 403 on every rotation route', function () {
    $role = Role::query()->firstOrCreate(['slug' => Role::EMPLOYE], ['name' => Role::EMPLOYE]);
    $user = User::factory()->create()->assignRole($role);
    $rotation = Rotation::factory()->create();

    $this->actingAs($user)->get(route('rotations.index'))->assertForbidden();
    $this->actingAs($user)->get(route('rotations.create'))->assertForbidden();
    $this->actingAs($user)->get(route('rotations.show', $rotation))->assertForbidden();
});

it('a user without any role gets a 403 on every rotation route', function () {
    $user = User::factory()->create();
    $rotation = Rotation::factory()->create();

    $this->actingAs($user)->get(route('rotations.index'))->assertForbidden();
    $this->actingAs($user)->get(route('rotations.create'))->assertForbidden();
    $this->actingAs($user)->get(route('rotations.show', $rotation))->assertForbidden();
});
