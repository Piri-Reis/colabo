<?php

use App\Livewire\Schedules\Generate;
use App\Models\Employee;
use App\Models\Laboratory;
use App\Models\LaboratoryOpeningHour;
use App\Models\Position;
use App\Models\PositionSchedule;
use App\Models\Profile;
use App\Models\Role;
use App\Models\Rotation;
use App\Models\RotationAssignment;
use App\Models\RotationWeek;
use App\Models\Schedule;
use App\Models\User;
use Livewire\Livewire;

function generateLwAdmin(): User
{
    $role = Role::query()->firstOrCreate(['slug' => Role::ADMINISTRATEUR], ['name' => Role::ADMINISTRATEUR]);

    return User::factory()->create()->assignRole($role);
}

function generateLwResponsableFor(Laboratory $laboratory): User
{
    $role = Role::query()->firstOrCreate(['slug' => Role::RESPONSABLE_LABORATOIRE], ['name' => Role::RESPONSABLE_LABORATOIRE]);
    $user = User::factory()->create()->assignRole($role);

    Employee::factory()->create(['user_id' => $user->id, 'laboratory_id' => $laboratory->id]);

    return $user->fresh();
}

function generateLwRotation(): Rotation
{
    $lab = Laboratory::factory()->create();
    LaboratoryOpeningHour::query()->create(['laboratory_id' => $lab->id, 'day_of_week' => 2, 'is_open' => true, 'opening_time' => '08:00', 'closing_time' => '18:00']);
    $profile = Profile::factory()->create();
    $employee = Employee::factory()->create(['laboratory_id' => $lab->id, 'profile_id' => $profile->id]);
    $position = Position::factory()->create(['laboratory_id' => $lab->id]);
    $position->profiles()->attach($profile->id);
    $positionSchedule = PositionSchedule::factory()->create(['position_id' => $position->id, 'day_of_week' => 2, 'start_time' => '08:00', 'end_time' => '12:00']);

    $rotation = Rotation::factory()->create(['laboratory_id' => $lab->id, 'weeks_count' => 1, 'start_date' => '2026-09-01', 'active' => true]);
    $week = RotationWeek::factory()->create(['rotation_id' => $rotation->id, 'week_number' => 1]);
    RotationAssignment::factory()->create([
        'rotation_week_id' => $week->id, 'employee_id' => $employee->id, 'day_of_week' => 2,
        'position_id' => $position->id, 'position_schedule_id' => $positionSchedule->id, 'is_rest_day' => false,
    ]);

    return $rotation;
}

it('generates a schedule and redirects to its show page', function () {
    $rotation = generateLwRotation();

    Livewire::actingAs(generateLwAdmin())
        ->test(Generate::class)
        ->set('rotation_id', $rotation->id)
        ->set('start_date', '2026-09-01')
        ->set('end_date', '2026-09-01')
        ->call('generate')
        ->assertHasNoErrors()
        ->assertRedirect();

    expect(Schedule::where('rotation_id', $rotation->id)->exists())->toBeTrue();
});

it('requires a rotation and a valid date range', function () {
    Livewire::actingAs(generateLwAdmin())
        ->test(Generate::class)
        ->set('rotation_id', null)
        ->set('start_date', '2026-09-05')
        ->set('end_date', '2026-09-01')
        ->call('generate')
        ->assertHasErrors(['rotation_id', 'end_date']);
});

it('forbids a responsable_laboratoire from generating a schedule for another laboratory', function () {
    $rotation = generateLwRotation();
    $otherLab = Laboratory::factory()->create();
    $responsable = generateLwResponsableFor($otherLab);

    Livewire::actingAs($responsable)
        ->test(Generate::class)
        ->set('rotation_id', $rotation->id)
        ->set('start_date', '2026-09-01')
        ->set('end_date', '2026-09-01')
        ->call('generate')
        ->assertForbidden();
});
