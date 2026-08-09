<?php

namespace App\Livewire\Laboratories;

use App\Livewire\Forms\LaboratoryForm;
use App\Models\Laboratory;
use App\Services\LaboratoryService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Form extends Component
{
    public LaboratoryForm $form;

    public ?Laboratory $laboratory = null;

    public function mount(?Laboratory $laboratory = null): void
    {
        $this->laboratory = $laboratory;

        $this->authorize($laboratory !== null ? 'update' : 'create', $laboratory ?? Laboratory::class);

        if ($laboratory !== null) {
            $this->form->setLaboratory($laboratory);
        } else {
            $this->form->initializeDefaultOpeningHours();
        }
    }

    public function save(LaboratoryService $service): void
    {
        $this->authorize($this->laboratory !== null ? 'update' : 'create', $this->laboratory ?? Laboratory::class);

        $this->form->validate();

        if (! $this->form->validateOpeningHoursConsistency()) {
            return;
        }

        if ($this->laboratory !== null) {
            $service->update($this->laboratory, $this->form->laboratoryData(), $this->form->openingHours);
        } else {
            $this->laboratory = $service->create($this->form->laboratoryData(), $this->form->openingHours);
        }

        $this->redirect(route('laboratories.show', $this->laboratory), navigate: true);
    }

    public function render(): View
    {
        return view('livewire.laboratories.form');
    }
}
