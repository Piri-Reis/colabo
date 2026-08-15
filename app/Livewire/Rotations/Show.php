<?php

namespace App\Livewire\Rotations;

use App\Models\Rotation;
use App\Services\RotationService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Show extends Component
{
    public Rotation $rotation;

    public function mount(Rotation $rotation): void
    {
        $this->authorize('view', $rotation);

        $this->rotation = $rotation;
    }

    public function toggleActive(RotationService $service): void
    {
        $this->authorize('update', $this->rotation);

        $service->toggleActive($this->rotation, Auth::user());

        $this->rotation->refresh();
    }

    public function render(): View
    {
        return view('livewire.rotations.show', [
            'rotation' => $this->rotation->load(['laboratory', 'weeks']),
        ]);
    }
}
