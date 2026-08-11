<?php

namespace App\Livewire\Employees;

use App\Models\Employee;
use App\Models\Laboratory;
use App\Models\Profile;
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

    public ?int $profileFilter = null;

    public ?string $statusFilter = null;

    public function mount(): void
    {
        $this->authorize('viewAny', Employee::class);
    }

    public function render(): View
    {
        return view('livewire.employees.index', [
            'employees' => $this->employees(),
            'laboratories' => Laboratory::query()->orderBy('name')->get(),
            'profiles' => Profile::query()->orderBy('name')->get(),
            'isAdministrateur' => Auth::user()->isAdministrateur(),
        ]);
    }

    protected function employees(): LengthAwarePaginator
    {
        $user = Auth::user();

        $query = Employee::query()->with(['laboratory', 'profile'])->orderBy('last_name');

        if ($user->isAdministrateur()) {
            // Seul l'administrateur peut filtrer librement par laboratoire.
            if ($this->laboratoryFilter !== null) {
                $query->where('laboratory_id', $this->laboratoryFilter);
            }
        } else {
            // Défense en profondeur : même si viewAny est passé, un non-admin
            // ne voit jamais que les employés de SON laboratoire — ou aucun
            // employé s'il n'est pas lui-même rattaché à un laboratoire.
            $query->where('laboratory_id', $user->employee?->laboratory_id ?? 0);
        }

        if ($this->profileFilter !== null) {
            $query->where('profile_id', $this->profileFilter);
        }

        if ($this->statusFilter !== null && $this->statusFilter !== '') {
            $query->where('active', $this->statusFilter === 'active');
        }

        return $query->paginate(15);
    }
}
