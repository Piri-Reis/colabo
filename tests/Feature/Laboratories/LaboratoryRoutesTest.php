<?php

use App\Models\Holiday;
use App\Models\Laboratory;
use App\Models\Role;
use App\Models\User;

function routesAdmin(): User
{
    $role = Role::query()->firstOrCreate(['slug' => Role::ADMINISTRATEUR], ['name' => Role::ADMINISTRATEUR]);

    return User::factory()->create()->assignRole($role);
}

it('renders the full laboratories index page', function () {
    Laboratory::factory()->create();

    $this->actingAs(routesAdmin())
        ->get(route('laboratories.index'))
        ->assertOk();
});

it('renders the laboratory creation page', function () {
    $this->actingAs(routesAdmin())
        ->get(route('laboratories.create'))
        ->assertOk();
});

it('renders the laboratory edit page', function () {
    $laboratory = Laboratory::factory()->create();

    $this->actingAs(routesAdmin())
        ->get(route('laboratories.edit', $laboratory))
        ->assertOk();
});

it('renders the laboratory show page with its closures and holiday exceptions sections', function () {
    $laboratory = Laboratory::factory()->create();
    $holiday = Holiday::factory()->create();
    $laboratory->holidayExceptions()->create(['holiday_id' => $holiday->id]);

    $this->actingAs(routesAdmin())
        ->get(route('laboratories.show', $laboratory))
        ->assertOk()
        ->assertSee($laboratory->name)
        ->assertSee($holiday->name);
});

it('renders the holidays index page', function () {
    Holiday::factory()->create();

    $this->actingAs(routesAdmin())
        ->get(route('holidays.index'))
        ->assertOk();
});

it('redirects guests to the login page for every laboratory route', function () {
    $laboratory = Laboratory::factory()->create();

    $this->get(route('laboratories.index'))->assertRedirect(route('login'));
    $this->get(route('laboratories.create'))->assertRedirect(route('login'));
    $this->get(route('laboratories.show', $laboratory))->assertRedirect(route('login'));
    $this->get(route('holidays.index'))->assertRedirect(route('login'));
});
