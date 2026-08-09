<?php

namespace Database\Seeders;

use App\Models\Holiday;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class HolidaySeeder extends Seeder
{
    /**
     * Seed the French national holiday calendar for the current and next year.
     */
    public function run(): void
    {
        foreach ([now()->year, now()->year + 1] as $year) {
            foreach ($this->holidaysForYear($year) as $date => $name) {
                Holiday::query()->updateOrCreate(
                    ['date' => $date],
                    ['name' => $name, 'active' => true],
                );
            }
        }
    }

    /**
     * @return array<string, string>
     */
    protected function holidaysForYear(int $year): array
    {
        $easter = Carbon::createFromTimestamp(easter_date($year, CAL_EASTER_ALWAYS_GREGORIAN));

        return [
            Carbon::create($year, 1, 1)->toDateString() => "Jour de l'an",
            $easter->copy()->addDay()->toDateString() => 'Lundi de Pâques',
            Carbon::create($year, 5, 1)->toDateString() => 'Fête du Travail',
            Carbon::create($year, 5, 8)->toDateString() => 'Victoire 1945',
            $easter->copy()->addDays(39)->toDateString() => 'Ascension',
            $easter->copy()->addDays(50)->toDateString() => 'Lundi de Pentecôte',
            Carbon::create($year, 7, 14)->toDateString() => 'Fête nationale',
            Carbon::create($year, 8, 15)->toDateString() => 'Assomption',
            Carbon::create($year, 11, 1)->toDateString() => 'Toussaint',
            Carbon::create($year, 11, 11)->toDateString() => 'Armistice',
            Carbon::create($year, 12, 25)->toDateString() => 'Noël',
        ];
    }
}
