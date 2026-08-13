<?php

namespace App\Livewire\Positions;

use App\Models\Laboratory;
use App\Models\Position;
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
        $this->authorize('viewAny', Position::class);
    }

    public function render(): View
    {
        return view('livewire.positions.index', [
            'positions' => $this->positions(),
            'laboratories' => Laboratory::query()->orderBy('name')->get(),
            'isAdministrateur' => Auth::user()->isAdministrateur(),
        ]);
    }

    protected function positions(): LengthAwarePaginator
    {
        $user = Auth::user();

        $query = Position::query()->with(['laboratory', 'profiles'])->orderBy('name');

        if ($user->isAdministrateur()) {
            if ($this->laboratoryFilter !== null) {
                $query->where('laboratory_id', $this->laboratoryFilter);
            }
        } else {
            // Défense en profondeur : même si viewAny est passé, un non-admin
            // ne voit jamais que les postes de SON laboratoire.
            $query->where('laboratory_id', $user->employee?->laboratory_id ?? 0);
        }

        if ($this->statusFilter !== null && $this->statusFilter !== '') {
            $query->where('active', $this->statusFilter === 'active');
        }

        return $query->paginate(15);
    }
}
