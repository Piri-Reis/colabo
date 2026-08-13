<?php

use App\Models\Employee;
use App\Models\Laboratory;
use App\Models\Position;
use App\Models\PositionSchedule;
use App\Models\Profile;
use App\Models\Skill;
use Illuminate\Database\QueryException;

it('belongs to a laboratory', function () {
    $laboratory = Laboratory::factory()->create();
    $position = Position::factory()->create(['laboratory_id' => $laboratory->id]);

    expect($position->laboratory->is($laboratory))->toBeTrue();
});

it('casts active to boolean', function () {
    $position = Position::factory()->create(['active' => 1]);

    expect($position->active)->toBeTrue();
});

it('enforces a unique code per laboratory but allows the same code in a different laboratory', function () {
    $labA = Laboratory::factory()->create();
    $labB = Laboratory::factory()->create();

    Position::factory()->create(['laboratory_id' => $labA->id, 'code' => 'ACCUEIL']);
    Position::factory()->create(['laboratory_id' => $labB->id, 'code' => 'ACCUEIL']);

    expect(fn () => Position::factory()->create(['laboratory_id' => $labA->id, 'code' => 'ACCUEIL']))
        ->toThrow(QueryException::class);
});

it('has many compatible profiles through the pivot', function () {
    $position = Position::factory()->create();
    $technicien = Profile::factory()->create();
    $secretaire = Profile::factory()->create();

    $position->profiles()->attach([$technicien->id, $secretaire->id]);

    expect($position->profiles)->toHaveCount(2);
});

it('has many required skills with a required_level through the pivot', function () {
    $position = Position::factory()->create();
    $skill = Skill::factory()->create();

    $position->skills()->attach($skill->id, ['required_level' => 3]);

    expect($position->skills()->first()->pivot->required_level)->toBe(3);
});

it('allows required_level to be null', function () {
    $position = Position::factory()->create();
    $skill = Skill::factory()->create();

    $position->skills()->attach($skill->id, ['required_level' => null]);

    expect($position->skills()->first()->pivot->required_level)->toBeNull();
});

it('has many schedules', function () {
    $position = Position::factory()->create();
    PositionSchedule::factory()->count(2)->create(['position_id' => $position->id]);

    expect($position->schedules)->toHaveCount(2);
});

it('cascades deletion of schedules and pivots when the position is deleted', function () {
    $position = Position::factory()->create();
    $skill = Skill::factory()->create();
    $profile = Profile::factory()->create();
    $position->skills()->attach($skill->id);
    $position->profiles()->attach($profile->id);
    PositionSchedule::factory()->create(['position_id' => $position->id]);

    $positionId = $position->id;
    $position->delete();

    expect(PositionSchedule::where('position_id', $positionId)->count())->toBe(0)
        ->and(DB::table('position_skill')->where('position_id', $positionId)->count())->toBe(0)
        ->and(DB::table('position_profile')->where('position_id', $positionId)->count())->toBe(0);
});

it('allows start_time before end_time on a schedule and reads back staffing numbers', function () {
    $schedule = PositionSchedule::factory()->create([
        'start_time' => '07:30',
        'end_time' => '12:30',
        'minimum_staff' => 2,
        'maximum_staff' => 4,
    ]);

    expect($schedule->start_time->format('H:i'))->toBe('07:30')
        ->and($schedule->end_time->format('H:i'))->toBe('12:30')
        ->and($schedule->minimum_staff)->toBe(2)
        ->and($schedule->maximum_staff)->toBe(4);
});

it('allows maximum_staff to be null', function () {
    $schedule = PositionSchedule::factory()->create(['maximum_staff' => null]);

    expect($schedule->maximum_staff)->toBeNull();
});

it('allows multiple overlapping schedules for the same position on the same day', function () {
    $position = Position::factory()->create();

    PositionSchedule::factory()->create([
        'position_id' => $position->id,
        'day_of_week' => 1,
        'start_time' => '07:30',
        'end_time' => '12:30',
    ]);

    PositionSchedule::factory()->create([
        'position_id' => $position->id,
        'day_of_week' => 1,
        'start_time' => '10:00',
        'end_time' => '18:00',
    ]);

    expect($position->schedules()->where('day_of_week', 1)->count())->toBe(2);
});

it('does not create a schedule_assignments-style relation to employee (out of scope for this phase)', function () {
    expect(method_exists(Position::class, 'employees'))->toBeFalse()
        ->and(method_exists(Employee::class, 'positions'))->toBeFalse();
});
