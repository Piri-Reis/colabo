<?php

namespace App\Livewire\Rotations;

use App\Models\Laboratory;
use App\Models\Rotation;
use Illuminate\Contracts\View\View;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    public ?int $laboratoryFilter = null;

    public ?string $statusFilter = null;

    public function mount(): void
    {
        $this->authorize('viewAny', Rotation::class);
    }

    public function render(): View
    {
        return view('livewire.rotations.index', [
            'rotations' => $this->rotations(),
            'laboratories' => Laboratory::query()->orderBy('name')->get(),
            'isAdministrateur' => Auth::user()->isAdministrateur(),
        ]);
    }

    protected function rotations(): LengthAwarePaginator
    {
        $user = Auth::user();

        $query = Rotation::query()->with('laboratory')->orderBy('name');

        if ($user->isAdministrateur()) {
            if ($this->laboratoryFilter !== null) {
                $query->where('laboratory_id', $this->laboratoryFilter);
            }
        } else {
            // Défense en profondeur : même si viewAny est passé, un non-admin
            // ne voit jamais que les rotations de SON laboratoire.
            $query->where('laboratory_id', $user->employee?->laboratory_id ?? 0);
        }

        if ($this->statusFilter !== null && $this->statusFilter !== '') {
            $query->where('active', $this->statusFilter === 'active');
        }

        return $query->paginate(15);
    }
}
