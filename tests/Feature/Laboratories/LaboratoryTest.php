<?php

use App\Models\Holiday;
use App\Models\Laboratory;
use App\Models\LaboratoryClosure;
use App\Models\LaboratoryHolidayException;
use App\Models\LaboratoryOpeningHour;
use Illuminate\Database\QueryException;

it('casts active to boolean', function () {
    $laboratory = Laboratory::factory()->create(['active' => 1]);

    expect($laboratory->active)->toBeTrue();
});

it('has opening hours, closures and holiday exceptions relations', function () {
    $laboratory = Laboratory::factory()->create();
    $holiday = Holiday::factory()->create();

    $laboratory->openingHours()->create([
        'day_of_week' => 1,
        'is_open' => true,
        'opening_time' => '08:00',
        'closing_time' => '18:00',
    ]);

    $laboratory->closures()->create([
        'start_datetime' => now(),
        'end_datetime' => now()->addDay(),
        'type' => LaboratoryClosure::AUTRE,
    ]);

    $laboratory->holidayExceptions()->create([
        'holiday_id' => $holiday->id,
    ]);

    expect($laboratory->openingHours)->toHaveCount(1)
        ->and($laboratory->closures)->toHaveCount(1)
        ->and($laboratory->holidayExceptions)->toHaveCount(1);
});

it('cascades deletion to its opening hours, closures and holiday exceptions', function () {
    $laboratory = Laboratory::factory()->create();
    $holiday = Holiday::factory()->create();

    $laboratory->openingHours()->create(['day_of_week' => 1, 'is_open' => false]);
    $laboratory->closures()->create([
        'start_datetime' => now(),
        'end_datetime' => now()->addDay(),
        'type' => LaboratoryClosure::AUTRE,
    ]);
    $laboratory->holidayExceptions()->create(['holiday_id' => $holiday->id]);

    $laboratoryId = $laboratory->id;

    $laboratory->delete();

    expect(LaboratoryOpeningHour::where('laboratory_id', $laboratoryId)->count())->toBe(0)
        ->and(LaboratoryClosure::where('laboratory_id', $laboratoryId)->count())->toBe(0)
        ->and(LaboratoryHolidayException::where('laboratory_id', $laboratoryId)->count())->toBe(0);
});

it('enforces a unique laboratory code', function () {
    Laboratory::factory()->create(['code' => 'LAB-001']);

    expect(fn () => Laboratory::factory()->create(['code' => 'LAB-001']))
        ->toThrow(QueryException::class);
});
