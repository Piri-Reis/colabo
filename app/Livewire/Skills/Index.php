<?php

namespace App\Livewire\Skills;

use App\Models\Skill;
use Illuminate\Contracts\View\View;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    public string $name = '';

    public string $slug = '';

    public ?string $description = null;

    public function mount(): void
    {
        $this->authorize('viewAny', Skill::class);
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'unique:skills,slug'],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function addSkill(): void
    {
        $this->authorize('create', Skill::class);

        $data = $this->validate();

        Skill::query()->create($data + ['active' => true]);

        $this->reset(['name', 'slug', 'description']);
    }

    public function toggleActive(int $skillId): void
    {
        $skill = Skill::query()->findOrFail($skillId);

        $this->authorize('update', $skill);

        $skill->update(['active' => ! $skill->active]);
    }

    public function render(): View
    {
        return view('livewire.skills.index', [
            'skills' => $this->skills(),
        ]);
    }

    protected function skills(): LengthAwarePaginator
    {
        return Skill::query()->orderBy('name')->paginate(15);
    }
}
