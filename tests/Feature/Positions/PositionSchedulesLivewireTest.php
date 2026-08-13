<?php

use App\Livewire\Positions\Schedules;
use App\Models\Employee;
use App\Models\Laboratory;
use App\Models\Position;
use App\Models\Role;
use App\Models\User;
use Livewire\Livewire;

function schedulesLwAdmin(): User
{
    $role = Role::query()->firstOrCreate(['slug' => Role::ADMINISTRATEUR], ['name' => Role::ADMINISTRATEUR]);

    return User::factory()->create()->assignRole($role);
}

function schedulesLwResponsableFor(Laboratory $laboratory): User
{
    $role = Role::query()->firstOrCreate(['slug' => Role::RESPONSABLE_LABORATOIRE], ['name' => Role::RESPONSABLE_LABORATOIRE]);
    $user = User::factory()->create()->assignRole($role);

    Employee::factory()->create(['user_id' => $user->id, 'laboratory_id' => $laboratory->id]);

    return $user->fresh();
}

it('adds a schedule to a position as administrateur', function () {
    $position = Position::factory()->create();

    Livewire::actingAs(schedulesLwAdmin())
        ->test(Schedules::class, ['position' => $position])
        ->set('day_of_week', 1)
        ->set('start_time', '07:30')
        ->set('end_time', '12:30')
        ->set('minimum_staff', 2)
        ->call('addSchedule')
        ->assertHasNoErrors();

    expect($position->schedules()->count())->toBe(1);
});

it('rejects an end_time before the start_time', function () {
    $position = Position::factory()->create();

    Livewire::actingAs(schedulesLwAdmin())
        ->test(Schedules::class, ['position' => $position])
        ->set('day_of_week', 1)
        ->set('start_time', '12:30')
        ->set('end_time', '07:30')
        ->set('minimum_staff', 1)
        ->call('addSchedule')
        ->assertHasErrors(['end_time']);
});

it('rejects a maximum_staff lower than minimum_staff', function () {
    $position = Position::factory()->create();

    Livewire::actingAs(schedulesLwAdmin())
        ->test(Schedules::class, ['position' => $position])
        ->set('day_of_week', 1)
        ->set('start_time', '07:30')
        ->set('end_time', '12:30')
        ->set('minimum_staff', 3)
        ->set('maximum_staff', 1)
        ->call('addSchedule')
        ->assertHasErrors(['maximum_staff']);
});

it('toggles a schedule active state instead of deleting it', function () {
    $position = Position::factory()->create();
    $schedule = $position->schedules()->create([
        'day_of_week' => 1,
        'start_time' => '07:30',
        'end_time' => '12:30',
        'minimum_staff' => 1,
        'active' => true,
    ]);

    Livewire::actingAs(schedulesLwAdmin())
        ->test(Schedules::class, ['position' => $position])
        ->call('toggleScheduleActive', $schedule->id);

    expect($schedule->fresh()->active)->toBeFalse()
        ->and($position->schedules()->count())->toBe(1);
});

it('rule 9 — forbids a responsable_laboratoire from adding a schedule to a position of another laboratory, even via a direct Livewire call', function () {
    $ownLab = Laboratory::factory()->create();
    $otherLab = Laboratory::factory()->create();
    $responsable = schedulesLwResponsableFor($ownLab);
    $positionInOtherLab = Position::factory()->create(['laboratory_id' => $otherLab->id]);

    Livewire::actingAs($responsable)
        ->test(Schedules::class, ['position' => $positionInOtherLab])
        ->set('day_of_week', 1)
        ->set('start_time', '07:30')
        ->set('end_time', '12:30')
        ->set('minimum_staff', 1)
        ->call('addSchedule')
        ->assertForbidden();
});

it('allows a responsable_laboratoire to add a schedule to a position of their own laboratory', function () {
    $lab = Laboratory::factory()->create();
    $responsable = schedulesLwResponsableFor($lab);
    $position = Position::factory()->create(['laboratory_id' => $lab->id]);

    Livewire::actingAs($responsable)
        ->test(Schedules::class, ['position' => $position])
        ->set('day_of_week', 1)
        ->set('start_time', '07:30')
        ->set('end_time', '12:30')
        ->set('minimum_staff', 1)
        ->call('addSchedule')
        ->assertHasNoErrors();

    expect($position->schedules()->count())->toBe(1);
});
