<?php

namespace App\Models;

use Database\Factories\PositionScheduleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['position_id', 'day_of_week', 'start_time', 'end_time', 'minimum_staff', 'maximum_staff', 'active'])]
class PositionSchedule extends Model
{
    /** @use HasFactory<PositionScheduleFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'day_of_week' => 'integer',
            'start_time' => 'datetime',
            'end_time' => 'datetime',
            'minimum_staff' => 'integer',
            'maximum_staff' => 'integer',
            'active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Position, $this>
     */
    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }
}
