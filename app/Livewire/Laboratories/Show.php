<?php

namespace App\Livewire\Laboratories;

use App\Models\Laboratory;
use App\Services\LaboratoryService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Show extends Component
{
    public Laboratory $laboratory;

    public function mount(Laboratory $laboratory): void
    {
        $this->authorize('view', $laboratory);

        $this->laboratory = $laboratory;
    }

    public function toggleActive(LaboratoryService $service): void
    {
        $this->authorize('update', $this->laboratory);

        if ($this->laboratory->active) {
            $service->deactivate($this->laboratory);
        } else {
            $service->activate($this->laboratory);
        }

        $this->laboratory->refresh();
    }

    public function render(): View
    {
        return view('livewire.laboratories.show', [
            'openingHours' => $this->openingHours(),
        ]);
    }

    protected function openingHours(): Collection
    {
        return $this->laboratory->openingHours()->orderBy('day_of_week')->get();
    }
}
