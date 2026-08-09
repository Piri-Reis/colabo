<?php

namespace App\Livewire\Laboratories;

use App\Models\Laboratory;
use Illuminate\Contracts\View\View;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    public function mount(): void
    {
        $this->authorize('viewAny', Laboratory::class);
    }

    public function render(): View
    {
        return view('livewire.laboratories.index', [
            'laboratories' => $this->laboratories(),
        ]);
    }

    protected function laboratories(): LengthAwarePaginator
    {
        return Laboratory::query()->orderBy('name')->paginate(15);
    }
}
