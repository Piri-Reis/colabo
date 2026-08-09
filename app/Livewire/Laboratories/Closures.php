<?php

namespace App\Livewire\Laboratories;

use App\Models\Laboratory;
use App\Models\LaboratoryClosure;
use App\Services\LaboratoryService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\Rule;
use Livewire\Component;

class Closures extends Component
{
    public Laboratory $laboratory;

    public string $start_datetime = '';

    public string $end_datetime = '';

    public string $type = LaboratoryClosure::FERMETURE_EXCEPTIONNELLE;

    public ?string $reason = null;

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
            'start_datetime' => ['required', 'date'],
            'end_datetime' => ['required', 'date', 'after_or_equal:start_datetime'],
            'type' => ['required', Rule::in(LaboratoryClosure::TYPES)],
            'reason' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function addClosure(LaboratoryService $service): void
    {
        $this->authorize('update', $this->laboratory);

        $data = $this->validate();

        $service->addClosure($this->laboratory, $data);

        $this->reset(['start_datetime', 'end_datetime', 'reason']);
        $this->type = LaboratoryClosure::FERMETURE_EXCEPTIONNELLE;
    }

    public function removeClosure(int $closureId, LaboratoryService $service): void
    {
        $this->authorize('update', $this->laboratory);

        $closure = $this->laboratory->closures()->findOrFail($closureId);

        $service->removeClosure($closure);
    }

    public function render(): View
    {
        return view('livewire.laboratories.closures', [
            'closures' => $this->closures(),
        ]);
    }

    protected function closures(): Collection
    {
        return $this->laboratory->closures()->orderByDesc('start_datetime')->get();
    }
}
