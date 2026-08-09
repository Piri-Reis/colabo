<?php

namespace App\Livewire\Holidays;

use App\Models\Holiday;
use Illuminate\Contracts\View\View;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    public string $date = '';

    public string $name = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Holiday::class);
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'date' => ['required', 'date', 'unique:holidays,date'],
            'name' => ['required', 'string', 'max:255'],
        ];
    }

    public function addHoliday(): void
    {
        $this->authorize('create', Holiday::class);

        $data = $this->validate();

        Holiday::query()->create($data);

        $this->reset(['date', 'name']);
    }

    public function toggleActive(int $holidayId): void
    {
        $holiday = Holiday::query()->findOrFail($holidayId);

        $this->authorize('update', $holiday);

        $holiday->update(['active' => ! $holiday->active]);
    }

    public function render(): View
    {
        return view('livewire.holidays.index', [
            'holidays' => $this->holidays(),
        ]);
    }

    protected function holidays(): LengthAwarePaginator
    {
        return Holiday::query()->orderByDesc('date')->paginate(15);
    }
}
