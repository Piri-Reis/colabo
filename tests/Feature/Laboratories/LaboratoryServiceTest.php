<?php

use App\Models\Holiday;
use App\Models\Laboratory;
use App\Models\LaboratoryClosure;
use App\Services\LaboratoryService;
use Illuminate\Support\Carbon;

beforeEach(function () {
    $this->service = app(LaboratoryService::class);
});

function labWeeklyHours(array $open): array
{
    $hours = [];

    for ($day = 0; $day <= 6; $day++) {
        $isOpen = in_array($day, $open, true);

        $hours[] = [
            'day_of_week' => $day,
            'is_open' => $isOpen,
            'opening_time' => $isOpen ? '08:00' : null,
            'closing_time' => $isOpen ? '18:00' : null,
        ];
    }

    return $hours;
}

test('create persists a laboratory with its weekly opening hours', function () {
    $laboratory = $this->service->create([
        'name' => 'Labo Test',
        'code' => 'LAB-TEST',
        'timezone' => 'Europe/Paris',
        'active' => true,
    ], labWeeklyHours([1, 2, 3, 4, 5]));

    expect($laboratory->openingHours)->toHaveCount(7)
        ->and($laboratory->openingHours->where('is_open', true))->toHaveCount(5);
});

test('update replaces the weekly opening hours without duplicating rows', function () {
    $laboratory = $this->service->create([
        'name' => 'Labo Test',
        'code' => 'LAB-TEST',
        'timezone' => 'Europe/Paris',
        'active' => true,
    ], labWeeklyHours([1, 2, 3, 4, 5]));

    $this->service->update($laboratory, ['name' => 'Labo Renommé'] + $laboratory->only(['code', 'timezone', 'active']), labWeeklyHours([1, 2, 3]));

    expect($laboratory->fresh()->name)->toBe('Labo Renommé')
        ->and($laboratory->openingHours()->count())->toBe(7)
        ->and($laboratory->openingHours()->where('is_open', true)->count())->toBe(3);
});

test('deactivate sets active to false and activate reverses it', function () {
    $laboratory = Laboratory::factory()->create(['active' => true]);

    $this->service->deactivate($laboratory);
    expect($laboratory->fresh()->active)->toBeFalse();

    $this->service->activate($laboratory);
    expect($laboratory->fresh()->active)->toBeTrue();
});

// Règle 1 : un laboratoire désactivé ne peut recevoir de planning.
test('rule 1 — an inactive laboratory is never open, regardless of its schedule', function () {
    $laboratory = $this->service->create([
        'name' => 'Labo Inactif',
        'code' => 'LAB-INACTIF',
        'timezone' => 'Europe/Paris',
        'active' => false,
    ], labWeeklyHours([0, 1, 2, 3, 4, 5, 6]));

    $monday = Carbon::now()->next(Carbon::MONDAY);

    expect($this->service->isOpenOn($laboratory, $monday))->toBeFalse();
});

// Règle 2 : un jour férié est fermé par défaut.
test('rule 2 — a holiday closes the laboratory by default, even if normally open that weekday', function () {
    $laboratory = $this->service->create([
        'name' => 'Labo',
        'code' => 'LAB-HOLIDAY',
        'timezone' => 'Europe/Paris',
        'active' => true,
    ], labWeeklyHours([0, 1, 2, 3, 4, 5, 6]));

    $holiday = Holiday::factory()->create(['date' => '2026-12-25', 'active' => true]);

    expect($this->service->isOpenOn($laboratory, Carbon::parse($holiday->date)))->toBeFalse();
});

// Règle 3 : une exception permet explicitement d'ouvrir un jour férié.
test('rule 3 — a laboratory_holiday_exception explicitly reopens the laboratory on a holiday', function () {
    $laboratory = $this->service->create([
        'name' => 'Labo',
        'code' => 'LAB-EXCEPTION',
        'timezone' => 'Europe/Paris',
        'active' => true,
    ], labWeeklyHours([1, 2, 3, 4, 5]));

    $holiday = Holiday::factory()->create(['date' => '2026-12-25', 'active' => true]);

    $this->service->addHolidayException($laboratory, [
        'holiday_id' => $holiday->id,
        'opening_time' => '08:00',
        'closing_time' => '12:00',
    ]);

    expect($this->service->isOpenOn($laboratory, Carbon::parse($holiday->date)))->toBeTrue();
});

// Règle 5 : l'exception doit être explicite, jamais déduite des horaires hebdomadaires.
test('rule 5 — without an explicit exception, weekly hours never imply an opening on a holiday', function () {
    $laboratory = $this->service->create([
        'name' => 'Labo',
        'code' => 'LAB-NOEXC',
        'timezone' => 'Europe/Paris',
        'active' => true,
    ], labWeeklyHours([0, 1, 2, 3, 4, 5, 6]));

    // Le laboratoire est ouvert tous les jours de la semaine, mais aucune exception
    // explicite n'existe pour ce jour férié : il doit rester fermé.
    $holiday = Holiday::factory()->create(['date' => '2026-12-25', 'active' => true]);

    expect($this->service->isOpenOn($laboratory, Carbon::parse($holiday->date)))->toBeFalse();
});

// Règle 4 : une fermeture exceptionnelle est prioritaire sur l'ouverture hebdomadaire (et sur une exception jour férié).
test('rule 4 — an exceptional closure takes priority over the weekly opening hours', function () {
    $laboratory = $this->service->create([
        'name' => 'Labo',
        'code' => 'LAB-CLOSURE',
        'timezone' => 'Europe/Paris',
        'active' => true,
    ], labWeeklyHours([0, 1, 2, 3, 4, 5, 6]));

    $tuesday = Carbon::now()->next(Carbon::TUESDAY);

    $this->service->addClosure($laboratory, [
        'start_datetime' => $tuesday->copy()->startOfDay(),
        'end_datetime' => $tuesday->copy()->endOfDay(),
        'type' => LaboratoryClosure::FERMETURE_EXCEPTIONNELLE,
        'reason' => 'Travaux',
    ]);

    expect($this->service->isOpenOn($laboratory, $tuesday))->toBeFalse();
});

test('rule 4 — an exceptional closure also overrides an explicit holiday exception', function () {
    $laboratory = $this->service->create([
        'name' => 'Labo',
        'code' => 'LAB-CLOSURE-VS-EXC',
        'timezone' => 'Europe/Paris',
        'active' => true,
    ], labWeeklyHours([1, 2, 3, 4, 5]));

    $holiday = Holiday::factory()->create(['date' => '2026-12-25', 'active' => true]);

    $this->service->addHolidayException($laboratory, [
        'holiday_id' => $holiday->id,
        'opening_time' => '08:00',
        'closing_time' => '12:00',
    ]);

    $this->service->addClosure($laboratory, [
        'start_datetime' => Carbon::parse($holiday->date)->startOfDay(),
        'end_datetime' => Carbon::parse($holiday->date)->endOfDay(),
        'type' => LaboratoryClosure::FERMETURE_EXCEPTIONNELLE,
        'reason' => 'Travaux imprévus',
    ]);

    expect($this->service->isOpenOn($laboratory, Carbon::parse($holiday->date)))->toBeFalse();
});

test('a laboratory is open on a normal weekday it is scheduled to be open', function () {
    $laboratory = $this->service->create([
        'name' => 'Labo',
        'code' => 'LAB-NORMAL',
        'timezone' => 'Europe/Paris',
        'active' => true,
    ], labWeeklyHours([1, 2, 3, 4, 5]));

    $monday = Carbon::now()->next(Carbon::MONDAY);

    expect($this->service->isOpenOn($laboratory, $monday))->toBeTrue();
});

test('a laboratory is closed on a normal weekday it is scheduled to be closed', function () {
    $laboratory = $this->service->create([
        'name' => 'Labo',
        'code' => 'LAB-CLOSEDDAY',
        'timezone' => 'Europe/Paris',
        'active' => true,
    ], labWeeklyHours([1, 2, 3, 4, 5]));

    $sunday = Carbon::now()->next(Carbon::SUNDAY);

    expect($this->service->isOpenOn($laboratory, $sunday))->toBeFalse();
});

test('closures and holiday exceptions can be removed', function () {
    $laboratory = Laboratory::factory()->create();
    $holiday = Holiday::factory()->create();

    $closure = $this->service->addClosure($laboratory, [
        'start_datetime' => now(),
        'end_datetime' => now()->addDay(),
        'type' => LaboratoryClosure::AUTRE,
    ]);

    $exception = $this->service->addHolidayException($laboratory, ['holiday_id' => $holiday->id]);

    $this->service->removeClosure($closure);
    $this->service->removeHolidayException($exception);

    expect($laboratory->closures()->count())->toBe(0)
        ->and($laboratory->holidayExceptions()->count())->toBe(0);
});
