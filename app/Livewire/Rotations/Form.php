<?php

namespace App\Livewire\Rotations;

use App\Livewire\Forms\RotationForm;
use App\Models\Laboratory;
use App\Models\Rotation;
use App\Services\RotationService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Form extends Component
{
    public RotationForm $form;

    public ?Rotation $rotation = null;

    public function mount(?Rotation $rotation = null): void
    {
        $this->rotation = $rotation;

        $this->authorize($rotation !== null ? 'update' : 'create', $rotation ?? Rotation::class);

        if ($rotation !== null) {
            $this->form->setRotation($rotation);

            return;
        }

        $actor = Auth::user();

        if (! $actor->isAdministrateur() && $actor->employee !== null) {
            $this->form->laboratory_id = $actor->employee->laboratory_id;
        }
    }

    public function save(RotationService $service): void
    {
        $this->authorize($this->rotation !== null ? 'update' : 'create', $this->rotation ?? Rotation::class);

        $this->form->validate();

        $actor = Auth::user();

        if ($this->rotation !== null) {
            $service->update($this->rotation, $this->form->rotationData(), $actor);
        } else {
            $this->rotation = $service->create($this->form->rotationData(), $actor);
        }

        $this->redirect(route('rotations.show', $this->rotation), navigate: true);
    }

    public function render(): View
    {
        return view('livewire.rotations.form', [
            'laboratories' => Laboratory::query()->orderBy('name')->get(),
            'canChooseLaboratory' => Auth::user()->isAdministrateur(),
        ]);
    }
}
