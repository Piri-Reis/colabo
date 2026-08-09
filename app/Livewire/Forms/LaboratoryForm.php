<?php

namespace App\Livewire\Forms;

use App\Models\Laboratory;
use Illuminate\Validation\Rule;
use Livewire\Form;

class LaboratoryForm extends Form
{
    public ?Laboratory $laboratory = null;

    public string $name = '';

    public string $code = '';

    public ?string $address = null;

    public ?string $postal_code = null;

    public ?string $city = null;

    public ?string $phone = null;

    public ?string $email = null;

    public string $timezone = 'Europe/Paris';

    public bool $active = true;

    /** @var array<int, array{day_of_week:int, is_open:bool, opening_time:?string, closing_time:?string}> */
    public array $openingHours = [];

    public const DAY_LABELS = [
        0 => 'Dimanche',
        1 => 'Lundi',
        2 => 'Mardi',
        3 => 'Mercredi',
        4 => 'Jeudi',
        5 => 'Vendredi',
        6 => 'Samedi',
    ];

    public function setLaboratory(Laboratory $laboratory): void
    {
        $this->laboratory = $laboratory;
        $this->name = $laboratory->name;
        $this->code = $laboratory->code;
        $this->address = $laboratory->address;
        $this->postal_code = $laboratory->postal_code;
        $this->city = $laboratory->city;
        $this->phone = $laboratory->phone;
        $this->email = $laboratory->email;
        $this->timezone = $laboratory->timezone;
        $this->active = $laboratory->active;

        $existing = $laboratory->openingHours()->orderBy('day_of_week')->get()->keyBy('day_of_week');

        $this->openingHours = collect(range(0, 6))->map(function (int $day) use ($existing) {
            $hour = $existing->get($day);

            return [
                'day_of_week' => $day,
                'is_open' => (bool) $hour?->is_open,
                'opening_time' => $hour?->opening_time?->format('H:i'),
                'closing_time' => $hour?->closing_time?->format('H:i'),
            ];
        })->all();
    }

    public function initializeDefaultOpeningHours(): void
    {
        $this->openingHours = collect(range(0, 6))->map(fn (int $day) => [
            'day_of_week' => $day,
            'is_open' => false,
            'opening_time' => null,
            'closing_time' => null,
        ])->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('laboratories', 'code')->ignore($this->laboratory?->id),
            ],
            'address' => ['nullable', 'string', 'max:255'],
            'postal_code' => ['nullable', 'string', 'max:10'],
            'city' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'timezone' => ['required', 'timezone'],
            'active' => ['boolean'],
            'openingHours' => ['required', 'array', 'size:7'],
            'openingHours.*.day_of_week' => ['required', 'integer', 'between:0,6'],
            'openingHours.*.is_open' => ['boolean'],
            'openingHours.*.opening_time' => ['nullable', 'date_format:H:i'],
            'openingHours.*.closing_time' => ['nullable', 'date_format:H:i'],
        ];
    }

    /**
     * Cross-field checks that plain array rules cannot express reliably:
     * an open day must have both times, and closing must be after opening.
     *
     * Uses addError() (rather than throwing) so error keys are correctly
     * prefixed with this form's property name by Livewire.
     */
    public function validateOpeningHoursConsistency(): bool
    {
        $isValid = true;

        foreach ($this->openingHours as $index => $hour) {
            if (! ($hour['is_open'] ?? false)) {
                continue;
            }

            if (empty($hour['opening_time']) || empty($hour['closing_time'])) {
                $this->addError("openingHours.{$index}.opening_time", "L'heure d'ouverture et de fermeture sont requises pour un jour ouvert.");
                $isValid = false;

                continue;
            }

            if ($hour['closing_time'] <= $hour['opening_time']) {
                $this->addError("openingHours.{$index}.closing_time", "L'heure de fermeture doit être postérieure à l'heure d'ouverture.");
                $isValid = false;
            }
        }

        return $isValid;
    }

    /**
     * @return array<string, mixed>
     */
    public function laboratoryData(): array
    {
        return [
            'name' => $this->name,
            'code' => $this->code,
            'address' => $this->address,
            'postal_code' => $this->postal_code,
            'city' => $this->city,
            'phone' => $this->phone,
            'email' => $this->email,
            'timezone' => $this->timezone,
            'active' => $this->active,
        ];
    }
}
