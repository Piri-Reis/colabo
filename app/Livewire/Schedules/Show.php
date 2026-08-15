<?php

namespace App\Livewire\Schedules;

use App\Models\Schedule;
use App\Services\PlanningService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Show extends Component
{
    public Schedule $schedule;

    public function mount(Schedule $schedule): void
    {
        $this->authorize('view', $schedule);

        $this->schedule = $schedule;
    }

    /**
     * Nommée validatePlanning (et non validate) pour ne pas entrer en
     * conflit avec Livewire\Component::validate(), utilisée en interne par
     * le composant Grid enfant.
     */
    public function validatePlanning(PlanningService $service): void
    {
        $this->authorize('validate', $this->schedule);

        $service->validate($this->schedule, Auth::user());

        $this->schedule->refresh();
    }

    public function lock(PlanningService $service): void
    {
        $this->authorize('lock', $this->schedule);

        $service->lock($this->schedule, Auth::user());

        $this->schedule->refresh();
    }

    public function render(PlanningService $service): View
    {
        return view('livewire.schedules.show', [
            'schedule' => $this->schedule->load(['laboratory', 'rotation', 'previousVersion']),
            'summary' => $service->summary($this->schedule),
            'staffingAlerts' => $service->staffingAlerts($this->schedule),
        ]);
    }
}
