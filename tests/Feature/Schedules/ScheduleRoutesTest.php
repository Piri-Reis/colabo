<?php

use App\Models\Employee;
use App\Models\Laboratory;
use App\Models\Role;
use App\Models\Schedule;
use App\Models\User;

function routesSchAdmin(): User
{
    $role = Role::query()->firstOrCreate(['slug' => Role::ADMINISTRATEUR], ['name' => Role::ADMINISTRATEUR]);

    return User::factory()->create()->assignRole($role);
}

function routesSchResponsableFor(Laboratory $laboratory): User
{
    $role = Role::query()->firstOrCreate(['slug' => Role::RESPONSABLE_LABORATOIRE], ['name' => Role::RESPONSABLE_LABORATOIRE]);
    $user = User::factory()->create()->assignRole($role);

    Employee::factory()->create(['user_id' => $user->id, 'laboratory_id' => $laboratory->id]);

    return $user->fresh();
}

it('renders the schedules index page', function () {
    Schedule::factory()->create();

    $this->actingAs(routesSchAdmin())
        ->get(route('schedules.index'))
        ->assertOk();
});

it('renders the schedule generation page', function () {
    $this->actingAs(routesSchAdmin())
        ->get(route('schedules.create'))
        ->assertOk();
});

it('renders the schedule show page with its grid section', function () {
    $schedule = Schedule::factory()->create();

    $this->actingAs(routesSchAdmin())
        ->get(route('schedules.show', $schedule))
        ->assertOk()
        ->assertSee($schedule->laboratory->name);
});

it('redirects guests to the login page for every schedule route', function () {
    $schedule = Schedule::factory()->create();

    $this->get(route('schedules.index'))->assertRedirect(route('login'));
    $this->get(route('schedules.create'))->assertRedirect(route('login'));
    $this->get(route('schedules.show', $schedule))->assertRedirect(route('login'));
});

it('a responsable_laboratoire gets a 403 when directly opening the URL of a schedule from another laboratory', function () {
    $ownLab = Laboratory::factory()->create();
    $otherLab = Laboratory::factory()->create();
    $responsable = routesSchResponsableFor($ownLab);
    $scheduleInOtherLab = Schedule::factory()->create(['laboratory_id' => $otherLab->id]);

    $this->actingAs($responsable)
        ->get(route('schedules.show', $scheduleInOtherLab))
        ->assertForbidden();
});

it('a responsable_laboratoire can open the show URL of a schedule from their own laboratory', function () {
    $ownLab = Laboratory::factory()->create();
    $responsable = routesSchResponsableFor($ownLab);
    $schedule = Schedule::factory()->create(['laboratory_id' => $ownLab->id]);

    $this->actingAs($responsable)
        ->get(route('schedules.show', $schedule))
        ->assertOk();
});

it('an employe gets a 403 on every schedule route', function () {
    $role = Role::query()->firstOrCreate(['slug' => Role::EMPLOYE], ['name' => Role::EMPLOYE]);
    $user = User::factory()->create()->assignRole($role);
    $schedule = Schedule::factory()->create();

    $this->actingAs($user)->get(route('schedules.index'))->assertForbidden();
    $this->actingAs($user)->get(route('schedules.create'))->assertForbidden();
    $this->actingAs($user)->get(route('schedules.show', $schedule))->assertForbidden();
});

it('a user without any role gets a 403 on every schedule route', function () {
    $user = User::factory()->create();
    $schedule = Schedule::factory()->create();

    $this->actingAs($user)->get(route('schedules.index'))->assertForbidden();
    $this->actingAs($user)->get(route('schedules.create'))->assertForbidden();
    $this->actingAs($user)->get(route('schedules.show', $schedule))->assertForbidden();
});
