<?php

namespace App\Models;

use Database\Factories\RotationAssignmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['rotation_week_id', 'employee_id', 'day_of_week', 'position_id', 'position_schedule_id', 'is_rest_day'])]
class RotationAssignment extends Model
{
    /** @use HasFactory<RotationAssignmentFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'day_of_week' => 'integer',
            'is_rest_day' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<RotationWeek, $this>
     */
    public function rotationWeek(): BelongsTo
    {
        return $this->belongsTo(RotationWeek::class);
    }

    /**
     * @return BelongsTo<Employee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * @return BelongsTo<Position, $this>
     */
    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    /**
     * @return BelongsTo<PositionSchedule, $this>
     */
    public function positionSchedule(): BelongsTo
    {
        return $this->belongsTo(PositionSchedule::class);
    }
}
