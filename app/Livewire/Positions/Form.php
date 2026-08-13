<?php

namespace App\Livewire\Positions;

use App\Livewire\Forms\PositionForm;
use App\Models\Laboratory;
use App\Models\Position;
use App\Models\Profile;
use App\Models\Skill;
use App\Services\PositionService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Form extends Component
{
    public PositionForm $form;

    public ?Position $position = null;

    public function mount(?Position $position = null): void
    {
        $this->position = $position;

        $this->authorize($position !== null ? 'update' : 'create', $position ?? Position::class);

        if ($position !== null) {
            $this->form->setPosition($position);

            return;
        }

        $actor = Auth::user();

        if (! $actor->isAdministrateur() && $actor->employee !== null) {
            $this->form->laboratory_id = $actor->employee->laboratory_id;
        }
    }

    public function save(PositionService $service): void
    {
        $this->authorize($this->position !== null ? 'update' : 'create', $this->position ?? Position::class);

        $this->form->validate();

        $actor = Auth::user();

        if ($this->position !== null) {
            $service->update($this->position, $this->form->positionData(), $this->form->profile_ids, $this->form->skillsData(), $actor);
        } else {
            $this->position = $service->create($this->form->positionData(), $this->form->profile_ids, $this->form->skillsData(), $actor);
        }

        $this->redirect(route('positions.show', $this->position), navigate: true);
    }

    public function render(): View
    {
        return view('livewire.positions.form', [
            'laboratories' => Laboratory::query()->orderBy('name')->get(),
            'profiles' => Profile::query()->where('active', true)->orderBy('name')->get(),
            'skills' => Skill::query()->where('active', true)->orderBy('name')->get(),
            'canChooseLaboratory' => Auth::user()->isAdministrateur(),
        ]);
    }
}
