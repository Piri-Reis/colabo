<?php

use App\Livewire\Schedules\Grid;
use App\Livewire\Schedules\Show;
use App\Models\Employee;
use App\Models\Laboratory;
use App\Models\Position;
use App\Models\PositionSchedule;
use App\Models\Role;
use App\Models\Schedule;
use App\Models\ScheduleAssignment;
use App\Models\User;
use Livewire\Livewire;

function showLwAdmin(): User
{
    $role = Role::query()->firstOrCreate(['slug' => Role::ADMINISTRATEUR], ['name' => Role::ADMINISTRATEUR]);

    return User::factory()->create()->assignRole($role);
}

function showLwResponsableFor(Laboratory $laboratory): User
{
    $role = Role::query()->firstOrCreate(['slug' => Role::RESPONSABLE_LABORATOIRE], ['name' => Role::RESPONSABLE_LABORATOIRE]);
    $user = User::factory()->create()->assignRole($role);

    Employee::factory()->create(['user_id' => $user->id, 'laboratory_id' => $laboratory->id]);

    return $user->fresh();
}

// --- Show : validatePlanning() / lock() ---

it('validates a previsionnel schedule', function () {
    $schedule = Schedule::factory()->create(['status' => Schedule::STATUS_PREVISIONNEL]);

    Livewire::actingAs(showLwAdmin())
        ->test(Show::class, ['schedule' => $schedule])
        ->call('validatePlanning')
        ->assertHasNoErrors();

    expect($schedule->fresh()->status)->toBe(Schedule::STATUS_VALIDE);
});

it('locks a valide schedule', function () {
    $schedule = Schedule::factory()->create(['status' => Schedule::STATUS_VALIDE]);

    Livewire::actingAs(showLwAdmin())
        ->test(Show::class, ['schedule' => $schedule])
        ->call('lock')
        ->assertHasNoErrors();

    expect($schedule->fresh()->status)->toBe(Schedule::STATUS_VERROUILLE);
});

it('forbids a responsable_laboratoire from validating a schedule of another laboratory', function () {
    $ownLab = Laboratory::factory()->create();
    $otherLab = Laboratory::factory()->create();
    $responsable = showLwResponsableFor($ownLab);
    $schedule = Schedule::factory()->create(['laboratory_id' => $otherLab->id, 'status' => Schedule::STATUS_PREVISIONNEL]);

    Livewire::actingAs($responsable)
        ->test(Show::class, ['schedule' => $schedule])
        ->assertForbidden();
});

// --- Grid : édition manuelle (K6) ---

it('edits a cell to a rest day', function () {
    $schedule = Schedule::factory()->create(['status' => Schedule::STATUS_PREVISIONNEL]);
    $assignment = ScheduleAssignment::factory()->create([
        'schedule_id' => $schedule->id, 'is_rest_day' => false, 'status' => ScheduleAssignment::STATUS_PREVU,
    ]);

    Livewire::actingAs(showLwAdmin())
        ->test(Grid::class, ['schedule' => $schedule])
        ->call('edit', $assignment->id)
        ->set('is_rest_day', true)
        ->call('save')
        ->assertHasNoErrors();

    expect($assignment->fresh()->is_rest_day)->toBeTrue()
        ->and($assignment->fresh()->source)->toBe(ScheduleAssignment::SOURCE_MANUEL);
});

it('surfaces the service validation error when the manual edit is incompatible', function () {
    $lab = Laboratory::factory()->create();
    $schedule = Schedule::factory()->create(['laboratory_id' => $lab->id, 'status' => Schedule::STATUS_PREVISIONNEL]);
    $employee = Employee::factory()->create(['laboratory_id' => $lab->id]);
    $assignment = ScheduleAssignment::factory()->create([
        'schedule_id' => $schedule->id, 'employee_id' => $employee->id, 'is_rest_day' => false, 'status' => ScheduleAssignment::STATUS_PREVU,
    ]);
    $position = Position::factory()->create(['laboratory_id' => $lab->id]); // aucun profil attaché : incompatible
    $positionSchedule = PositionSchedule::factory()->create(['position_id' => $position->id]);

    Livewire::actingAs(showLwAdmin())
        ->test(Grid::class, ['schedule' => $schedule])
        ->call('edit', $assignment->id)
        ->set('is_rest_day', false)
        ->set('position_id', $position->id)
        ->set('position_schedule_id', $positionSchedule->id)
        ->call('save')
        ->assertHasErrors(['position_id']);
});

it('forbids a responsable_laboratoire from editing a cell of another laboratory, even via a direct Livewire call', function () {
    $ownLab = Laboratory::factory()->create();
    $otherLab = Laboratory::factory()->create();
    $responsable = showLwResponsableFor($ownLab);
    $schedule = Schedule::factory()->create(['laboratory_id' => $otherLab->id]);
    $assignment = ScheduleAssignment::factory()->create(['schedule_id' => $schedule->id]);

    Livewire::actingAs($responsable)
        ->test(Grid::class, ['schedule' => $schedule])
        ->call('edit', $assignment->id)
        ->assertForbidden();
});

it('refuses editing a cell on a verrouillé schedule', function () {
    $schedule = Schedule::factory()->create(['status' => Schedule::STATUS_VERROUILLE]);
    $assignment = ScheduleAssignment::factory()->create(['schedule_id' => $schedule->id, 'is_rest_day' => false, 'status' => ScheduleAssignment::STATUS_PREVU]);

    Livewire::actingAs(showLwAdmin())
        ->test(Grid::class, ['schedule' => $schedule])
        ->call('edit', $assignment->id)
        ->set('is_rest_day', true)
        ->call('save')
        ->assertHasErrors(['status']);
});
