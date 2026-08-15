<?php

namespace App\Livewire\Forms;

use App\Models\Rotation;
use Illuminate\Validation\Rule;
use Livewire\Form;

class RotationForm extends Form
{
    public ?Rotation $rotation = null;

    public ?int $laboratory_id = null;

    public string $name = '';

    public ?string $description = null;

    public ?int $weeks_count = null;

    public string $start_date = '';

    public bool $active = true;

    public function setRotation(Rotation $rotation): void
    {
        $this->rotation = $rotation;
        $this->laboratory_id = $rotation->laboratory_id;
        $this->name = $rotation->name;
        $this->description = $rotation->description;
        $this->weeks_count = $rotation->weeks_count;
        $this->start_date = $rotation->start_date->format('Y-m-d');
        $this->active = $rotation->active;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'laboratory_id' => ['required', 'exists:laboratories,id'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'weeks_count' => ['required', Rule::in(Rotation::WEEKS_COUNTS)],
            'start_date' => ['required', 'date'],
            'active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function rotationData(): array
    {
        return [
            'laboratory_id' => $this->laboratory_id,
            'name' => $this->name,
            'description' => $this->description,
            'weeks_count' => $this->weeks_count,
            'start_date' => $this->start_date,
            'active' => $this->active,
        ];
    }
}
