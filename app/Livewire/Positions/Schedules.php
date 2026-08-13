<?php

namespace App\Livewire\Positions;

use App\Models\Position;
use App\Services\PositionService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class Schedules extends Component
{
    public Position $position;

    public ?int $day_of_week = null;

    public string $start_time = '';

    public string $end_time = '';

    public int $minimum_staff = 1;

    public ?int $maximum_staff = null;

    public function mount(Position $position): void
    {
        $this->position = $position;
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'day_of_week' => ['required', 'integer', 'between:0,6'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'minimum_staff' => ['required', 'integer', 'min:1'],
            'maximum_staff' => ['nullable', 'integer', 'gte:minimum_staff'],
        ];
    }

    public function addSchedule(PositionService $service): void
    {
        $this->authorize('update', $this->position);

        $data = $this->validate();

        $service->addSchedule($this->position, $data, Auth::user());

        $this->reset(['day_of_week', 'start_time', 'end_time', 'maximum_staff']);
        $this->minimum_staff = 1;
    }

    public function toggleScheduleActive(int $scheduleId, PositionService $service): void
    {
        $this->authorize('update', $this->position);

        $schedule = $this->position->schedules()->findOrFail($scheduleId);

        $service->toggleScheduleActive($this->position, $schedule, Auth::user());
    }

    public function render(): View
    {
        return view('livewire.positions.schedules', [
            'schedules' => $this->position->schedules()->orderBy('day_of_week')->orderBy('start_time')->get(),
        ]);
    }
}
