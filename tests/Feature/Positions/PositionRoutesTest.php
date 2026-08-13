<?php

use App\Models\Employee;
use App\Models\Laboratory;
use App\Models\Position;
use App\Models\Profile;
use App\Models\Role;
use App\Models\User;

function routesPosAdmin(): User
{
    $role = Role::query()->firstOrCreate(['slug' => Role::ADMINISTRATEUR], ['name' => Role::ADMINISTRATEUR]);

    return User::factory()->create()->assignRole($role);
}

function routesPosResponsableFor(Laboratory $laboratory): User
{
    $role = Role::query()->firstOrCreate(['slug' => Role::RESPONSABLE_LABORATOIRE], ['name' => Role::RESPONSABLE_LABORATOIRE]);
    $user = User::factory()->create()->assignRole($role);

    Employee::factory()->create(['user_id' => $user->id, 'laboratory_id' => $laboratory->id]);

    return $user->fresh();
}

it('renders the positions index page', function () {
    Position::factory()->create();

    $this->actingAs(routesPosAdmin())
        ->get(route('positions.index'))
        ->assertOk();
});

it('renders the position creation page', function () {
    Profile::factory()->create();

    $this->actingAs(routesPosAdmin())
        ->get(route('positions.create'))
        ->assertOk();
});

it('renders the position show page with its schedules section', function () {
    $position = Position::factory()->create();
    $position->schedules()->create([
        'day_of_week' => 1,
        'start_time' => '07:30',
        'end_time' => '12:30',
        'minimum_staff' => 2,
    ]);

    $this->actingAs(routesPosAdmin())
        ->get(route('positions.show', $position))
        ->assertOk()
        ->assertSee($position->name);
});

it('renders the position edit page', function () {
    $position = Position::factory()->create();

    $this->actingAs(routesPosAdmin())
        ->get(route('positions.edit', $position))
        ->assertOk();
});

it('redirects guests to the login page for every position route', function () {
    $position = Position::factory()->create();

    $this->get(route('positions.index'))->assertRedirect(route('login'));
    $this->get(route('positions.create'))->assertRedirect(route('login'));
    $this->get(route('positions.show', $position))->assertRedirect(route('login'));
});

it('rule 9 — a responsable_laboratoire gets a 403 when directly opening the URL of a position from another laboratory', function () {
    $ownLab = Laboratory::factory()->create();
    $otherLab = Laboratory::factory()->create();
    $responsable = routesPosResponsableFor($ownLab);
    $positionInOtherLab = Position::factory()->create(['laboratory_id' => $otherLab->id]);

    $this->actingAs($responsable)
        ->get(route('positions.show', $positionInOtherLab))
        ->assertForbidden();

    $this->actingAs($responsable)
        ->get(route('positions.edit', $positionInOtherLab))
        ->assertForbidden();
});

it('rule 6 — a responsable_laboratoire can open the show and edit URLs of a position from their own laboratory', function () {
    $ownLab = Laboratory::factory()->create();
    $responsable = routesPosResponsableFor($ownLab);
    $position = Position::factory()->create(['laboratory_id' => $ownLab->id]);

    $this->actingAs($responsable)
        ->get(route('positions.show', $position))
        ->assertOk();

    $this->actingAs($responsable)
        ->get(route('positions.edit', $position))
        ->assertOk();
});

it('an employe gets a 403 on every position route', function () {
    $role = Role::query()->firstOrCreate(['slug' => Role::EMPLOYE], ['name' => Role::EMPLOYE]);
    $user = User::factory()->create()->assignRole($role);
    $position = Position::factory()->create();

    $this->actingAs($user)->get(route('positions.index'))->assertForbidden();
    $this->actingAs($user)->get(route('positions.create'))->assertForbidden();
    $this->actingAs($user)->get(route('positions.show', $position))->assertForbidden();
});

it('a user without any role gets a 403 on every position route', function () {
    $user = User::factory()->create();
    $position = Position::factory()->create();

    $this->actingAs($user)->get(route('positions.index'))->assertForbidden();
    $this->actingAs($user)->get(route('positions.create'))->assertForbidden();
    $this->actingAs($user)->get(route('positions.show', $position))->assertForbidden();
});
