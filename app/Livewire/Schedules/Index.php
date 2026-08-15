<?php

namespace App\Livewire\Schedules;

use App\Models\Laboratory;
use App\Models\Schedule;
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
        $this->authorize('viewAny', Schedule::class);
    }

    public function render(): View
    {
        return view('livewire.schedules.index', [
            'schedules' => $this->schedules(),
            'laboratories' => Laboratory::query()->orderBy('name')->get(),
            'isAdministrateur' => Auth::user()->isAdministrateur(),
            'statuses' => Schedule::STATUSES,
        ]);
    }

    protected function schedules(): LengthAwarePaginator
    {
        $user = Auth::user();

        $query = Schedule::query()->with('laboratory')->orderByDesc('start_date');

        if ($user->isAdministrateur()) {
            if ($this->laboratoryFilter !== null) {
                $query->where('laboratory_id', $this->laboratoryFilter);
            }
        } else {
            // Défense en profondeur : même si viewAny est passé, un non-admin
            // ne voit jamais que les plannings de SON laboratoire.
            $query->where('laboratory_id', $user->employee?->laboratory_id ?? 0);
        }

        if ($this->statusFilter !== null && $this->statusFilter !== '') {
            $query->where('status', $this->statusFilter);
        }

        return $query->paginate(15);
    }
}
