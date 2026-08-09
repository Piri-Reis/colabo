<?php

namespace App\Livewire\Laboratories;

use App\Models\Holiday;
use App\Models\Laboratory;
use App\Services\LaboratoryService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\Rule;
use Livewire\Component;

class HolidayExceptions extends Component
{
    public Laboratory $laboratory;

    public ?int $holiday_id = null;

    public ?string $opening_time = null;

    public ?string $closing_time = null;

    public function mount(Laboratory $laboratory): void
    {
        $this->laboratory = $laboratory;
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'holiday_id' => [
                'required',
                Rule::exists('holidays', 'id'),
                Rule::unique('laboratory_holiday_exceptions', 'holiday_id')
                    ->where('laboratory_id', $this->laboratory->id),
            ],
            'opening_time' => ['nullable', 'date_format:H:i'],
            'closing_time' => ['nullable', 'date_format:H:i', 'after:opening_time'],
        ];
    }

    public function addException(LaboratoryService $service): void
    {
        $this->authorize('update', $this->laboratory);

        $data = $this->validate();

        $service->addHolidayException($this->laboratory, $data);

        $this->reset(['holiday_id', 'opening_time', 'closing_time']);
    }

    public function removeException(int $exceptionId, LaboratoryService $service): void
    {
        $this->authorize('update', $this->laboratory);

        $exception = $this->laboratory->holidayExceptions()->findOrFail($exceptionId);

        $service->removeHolidayException($exception);
    }

    public function render(): View
    {
        return view('livewire.laboratories.holiday-exceptions', [
            'exceptions' => $this->exceptions(),
            'availableHolidays' => $this->availableHolidays(),
        ]);
    }

    protected function exceptions(): Collection
    {
        return $this->laboratory->holidayExceptions()->with('holiday')->get();
    }

    protected function availableHolidays(): Collection
    {
        return Holiday::query()->where('active', true)->orderBy('date')->get();
    }
}
