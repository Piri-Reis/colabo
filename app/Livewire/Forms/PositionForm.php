<?php

namespace App\Livewire\Forms;

use App\Models\Position;
use Illuminate\Validation\Rule;
use Livewire\Form;

class PositionForm extends Form
{
    public ?Position $position = null;

    public ?int $laboratory_id = null;

    public string $name = '';

    public string $code = '';

    public ?string $description = null;

    public bool $active = true;

    /** @var array<int, int> */
    public array $profile_ids = [];

    /** @var array<int, int> */
    public array $skill_ids = [];

    /** @var array<int, int|string|null> */
    public array $skill_required_levels = [];

    public function setPosition(Position $position): void
    {
        $this->position = $position;
        $this->laboratory_id = $position->laboratory_id;
        $this->name = $position->name;
        $this->code = $position->code;
        $this->description = $position->description;
        $this->active = $position->active;
        $this->profile_ids = $position->profiles()->pluck('profiles.id')->all();

        foreach ($position->skills as $skill) {
            $this->skill_ids[] = $skill->id;
            $this->skill_required_levels[$skill->id] = $skill->pivot->required_level;
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'laboratory_id' => ['required', 'exists:laboratories,id'],
            'name' => ['required', 'string', 'max:255'],
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('positions', 'code')
                    ->where('laboratory_id', $this->laboratory_id)
                    ->ignore($this->position?->id),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'active' => ['boolean'],
            'profile_ids' => ['array'],
            'profile_ids.*' => ['exists:profiles,id'],
            'skill_ids' => ['array'],
            'skill_ids.*' => ['exists:skills,id'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function positionData(): array
    {
        return [
            'laboratory_id' => $this->laboratory_id,
            'name' => $this->name,
            'code' => $this->code,
            'description' => $this->description,
            'active' => $this->active,
        ];
    }

    /**
     * @return array<int, int|null>
     */
    public function skillsData(): array
    {
        $skills = [];

        foreach ($this->skill_ids as $skillId) {
            $level = $this->skill_required_levels[$skillId] ?? null;
            $skills[$skillId] = ($level === null || $level === '') ? null : (int) $level;
        }

        return $skills;
    }
}
