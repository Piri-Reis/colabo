<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

class PositionSkill extends Pivot
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'required_level' => 'integer',
        ];
    }
}
