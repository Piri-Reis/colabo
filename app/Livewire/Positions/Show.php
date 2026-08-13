<?php

namespace App\Livewire\Positions;

use App\Models\Position;
use App\Services\PositionService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Show extends Component
{
    public Position $position;

    public function mount(Position $position): void
    {
        $this->authorize('view', $position);

        $this->position = $position;
    }

    public function toggleActive(PositionService $service): void
    {
        $this->authorize('update', $this->position);

        $service->toggleActive($this->position, Auth::user());

        $this->position->refresh();
    }

    public function render(): View
    {
        return view('livewire.positions.show', [
            'position' => $this->position->load(['laboratory', 'profiles', 'skills']),
        ]);
    }
}
