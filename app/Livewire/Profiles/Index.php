<?php

namespace App\Livewire\Profiles;

use App\Models\Profile;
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
        $this->authorize('viewAny', Profile::class);
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'unique:profiles,slug'],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function addProfile(): void
    {
        $this->authorize('create', Profile::class);

        $data = $this->validate();

        Profile::query()->create($data + ['active' => true]);

        $this->reset(['name', 'slug', 'description']);
    }

    public function toggleActive(int $profileId): void
    {
        $profile = Profile::query()->findOrFail($profileId);

        $this->authorize('update', $profile);

        $profile->update(['active' => ! $profile->active]);
    }

    public function render(): View
    {
        return view('livewire.profiles.index', [
            'profiles' => $this->profiles(),
        ]);
    }

    protected function profiles(): LengthAwarePaginator
    {
        return Profile::query()->orderBy('name')->paginate(15);
    }
}
