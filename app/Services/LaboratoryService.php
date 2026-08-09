<?php

namespace App\Services;

use App\Models\Holiday;
use App\Models\Laboratory;
use App\Models\LaboratoryClosure;
use App\Models\LaboratoryHolidayException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class LaboratoryService
{
    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, array{day_of_week:int, is_open:bool, opening_time:?string, closing_time:?string}>  $openingHours
     */
    public function create(array $data, array $openingHours): Laboratory
    {
        return DB::transaction(function () use ($data, $openingHours) {
            $laboratory = Laboratory::query()->create($data);

            $this->syncOpeningHours($laboratory, $openingHours);

            return $laboratory;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, array{day_of_week:int, is_open:bool, opening_time:?string, closing_time:?string}>  $openingHours
     */
    public function update(Laboratory $laboratory, array $data, array $openingHours): Laboratory
    {
        return DB::transaction(function () use ($laboratory, $data, $openingHours) {
            $laboratory->update($data);

            $this->syncOpeningHours($laboratory, $openingHours);

            return $laboratory->refresh();
        });
    }

    public function deactivate(Laboratory $laboratory): Laboratory
    {
        $laboratory->update(['active' => false]);

        return $laboratory;
    }

    public function activate(Laboratory $laboratory): Laboratory
    {
        $laboratory->update(['active' => true]);

        return $laboratory;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function addClosure(Laboratory $laboratory, array $data): LaboratoryClosure
    {
        return $laboratory->closures()->create($data);
    }

    public function removeClosure(LaboratoryClosure $closure): void
    {
        $closure->delete();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function addHolidayException(Laboratory $laboratory, array $data): LaboratoryHolidayException
    {
        return $laboratory->holidayExceptions()->create($data);
    }

    public function removeHolidayException(LaboratoryHolidayException $exception): void
    {
        $exception->delete();
    }

    /**
     * Determine whether a laboratory can receive schedule assignments on a given date.
     *
     * Priority: laboratoire inactif > fermeture exceptionnelle > jour férié sans exception
     * d'ouverture explicite > horaires hebdomadaires.
     */
    public function isOpenOn(Laboratory $laboratory, Carbon $date): bool
    {
        if (! $laboratory->active) {
            return false;
        }

        if ($this->hasClosureOn($laboratory, $date)) {
            return false;
        }

        $holiday = $this->holidayOn($date);

        if ($holiday !== null) {
            // Un jour férié est fermé par défaut : seule une exception explicite l'ouvre.
            // Ne jamais déduire l'ouverture à partir des horaires hebdomadaires ce jour-là.
            return $this->hasHolidayException($laboratory, $holiday);
        }

        return $this->hasWeeklyOpeningOn($laboratory, $date);
    }

    protected function hasClosureOn(Laboratory $laboratory, Carbon $date): bool
    {
        return $laboratory->closures()
            ->where('start_datetime', '<=', $date->copy()->endOfDay())
            ->where('end_datetime', '>=', $date->copy()->startOfDay())
            ->exists();
    }

    protected function holidayOn(Carbon $date): ?Holiday
    {
        return Holiday::query()
            ->where('date', $date->toDateString())
            ->where('active', true)
            ->first();
    }

    protected function hasHolidayException(Laboratory $laboratory, Holiday $holiday): bool
    {
        return $laboratory->holidayExceptions()
            ->where('holiday_id', $holiday->id)
            ->exists();
    }

    protected function hasWeeklyOpeningOn(Laboratory $laboratory, Carbon $date): bool
    {
        return $laboratory->openingHours()
            ->where('day_of_week', $date->dayOfWeek)
            ->where('is_open', true)
            ->exists();
    }

    /**
     * @param  array<int, array{day_of_week:int, is_open:bool, opening_time:?string, closing_time:?string}>  $openingHours
     */
    protected function syncOpeningHours(Laboratory $laboratory, array $openingHours): void
    {
        foreach ($openingHours as $hour) {
            $laboratory->openingHours()->updateOrCreate(
                ['day_of_week' => $hour['day_of_week']],
                [
                    'is_open' => $hour['is_open'],
                    'opening_time' => $hour['is_open'] ? $hour['opening_time'] : null,
                    'closing_time' => $hour['is_open'] ? $hour['closing_time'] : null,
                ]
            );
        }
    }
}
