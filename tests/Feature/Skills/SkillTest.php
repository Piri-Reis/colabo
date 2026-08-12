<?php

use App\Models\Employee;
use App\Models\Skill;
use Illuminate\Database\QueryException;

it('casts active to boolean', function () {
    $skill = Skill::factory()->create(['active' => 1]);

    expect($skill->active)->toBeTrue();
});

it('enforces a unique slug', function () {
    Skill::factory()->create(['slug' => 'duplicate-skill']);

    expect(fn () => Skill::factory()->create(['slug' => 'duplicate-skill']))
        ->toThrow(QueryException::class);
});

it('has many employees through the pivot with level and validity attributes', function () {
    $skill = Skill::factory()->create();
    $employee = Employee::factory()->create();

    $employee->skills()->attach($skill->id, [
        'level' => 3,
        'valid_from' => '2024-01-01',
        'valid_until' => '2025-01-01',
    ]);

    $attached = $skill->employees()->first();

    expect($attached->pivot->level)->toBe(3)
        ->and($attached->pivot->valid_from->toDateString())->toBe('2024-01-01')
        ->and($attached->pivot->valid_until->toDateString())->toBe('2025-01-01');
});
