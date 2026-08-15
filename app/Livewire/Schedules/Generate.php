<?php

namespace App\Livewire\Schedules;

use App\Models\Rotation;
use App\Models\Schedule;
use App\Services\PlanningService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Generate extends Component
{
    public ?int $rotation_id = null;

    public string $start_date = '';

    public string $end_date = '';

    public function mount(): void
    {
        $this->authorize('create', Schedule::class);
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'rotation_id' => ['required', 'exists:rotations,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ];
    }

    /**
     * La validation des règles bloquantes (RULES.md §2) est entièrement
     * déléguée à PlanningService::generate() ; ce composant ne fait que
     * transmettre le choix du gabarit et de la période.
     */
    public function generate(PlanningService $service): void
    {
        $this->authorize('create', Schedule::class);

        $data = $this->validate();

        $rotation = Rotation::query()->findOrFail($data['rotation_id']);

        $schedule = $service->generate(
            $rotation,
            Carbon::parse($data['start_date']),
            Carbon::parse($data['end_date']),
            Auth::user(),
        );

        $this->redirect(route('schedules.show', $schedule), navigate: true);
    }

    public function render(): View
    {
        return view('livewire.schedules.generate', [
            'rotations' => $this->rotations(),
        ]);
    }

    /**
     * @return Collection<int, Rotation>
     */
    protected function rotations(): Collection
    {
        $user = Auth::user();

        $query = Rotation::query()->where('active', true)->with('laboratory')->orderBy('name');

        if (! $user->isAdministrateur()) {
            $query->where('laboratory_id', $user->employee?->laboratory_id ?? 0);
        }

        return $query->get();
    }
}
