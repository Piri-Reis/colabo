<?php

namespace Database\Seeders;

use App\Models\Holiday;
use App\Models\LaboratoryClosure;
use App\Services\LaboratoryService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class LaboratorySeeder extends Seeder
{
    /**
     * Seed a realistic demo set of laboratories with their opening hours,
     * one exceptional closure and one holiday opening exception.
     */
    public function run(LaboratoryService $service): void
    {
        $central = $service->create([
            'name' => 'Laboratoire Central',
            'code' => 'LAB-CENTRAL',
            'address' => '12 rue de la République',
            'postal_code' => '69001',
            'city' => 'Lyon',
            'phone' => '0472000000',
            'email' => 'contact@labo-central.example',
            'timezone' => 'Europe/Paris',
            'active' => true,
        ], $this->weeklyHours(open: [1, 2, 3, 4, 5, 6], morningOnlySaturday: true));

        $nord = $service->create([
            'name' => 'Laboratoire Nord',
            'code' => 'LAB-NORD',
            'address' => '5 avenue Pasteur',
            'postal_code' => '59000',
            'city' => 'Lille',
            'phone' => null,
            'email' => 'contact@labo-nord.example',
            'timezone' => 'Europe/Paris',
            'active' => true,
        ], $this->weeklyHours(open: [1, 2, 3, 4, 5]));

        $service->create([
            'name' => 'Laboratoire Sud',
            'code' => 'LAB-SUD',
            'address' => null,
            'postal_code' => null,
            'city' => 'Marseille',
            'phone' => null,
            'email' => null,
            'timezone' => 'Europe/Paris',
            'active' => false,
        ], $this->weeklyHours(open: [1, 2, 3, 4, 5]));

        $service->addClosure($central, [
            'start_datetime' => Carbon::create(now()->year, 8, 1)->startOfDay(),
            'end_datetime' => Carbon::create(now()->year, 8, 15)->endOfDay(),
            'type' => LaboratoryClosure::FERMETURE_ANNUELLE,
            'reason' => 'Fermeture annuelle estivale',
        ]);

        $feteDuTravail = Holiday::query()
            ->where('name', 'Fête du Travail')
            ->where('date', '>=', now()->startOfYear())
            ->orderBy('date')
            ->first();

        if ($feteDuTravail !== null) {
            $service->addHolidayException($nord, [
                'holiday_id' => $feteDuTravail->id,
                'opening_time' => '08:00',
                'closing_time' => '12:00',
            ]);
        }
    }

    /**
     * @param  array<int, int>  $open
     * @return array<int, array{day_of_week:int, is_open:bool, opening_time:?string, closing_time:?string}>
     */
    protected function weeklyHours(array $open, bool $morningOnlySaturday = false): array
    {
        $hours = [];

        for ($day = 0; $day <= 6; $day++) {
            if (! in_array($day, $open, true)) {
                $hours[] = ['day_of_week' => $day, 'is_open' => false, 'opening_time' => null, 'closing_time' => null];

                continue;
            }

            $closing = ($day === 6 && $morningOnlySaturday) ? '12:00' : '18:00';

            $hours[] = ['day_of_week' => $day, 'is_open' => true, 'opening_time' => '08:00', 'closing_time' => $closing];
        }

        return $hours;
    }
}
