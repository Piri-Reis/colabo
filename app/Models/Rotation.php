<?php

namespace App\Models;

use Database\Factories\RotationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

#[Fillable(['laboratory_id', 'name', 'description', 'weeks_count', 'start_date', 'active'])]
class Rotation extends Model
{
    /** @use HasFactory<RotationFactory> */
    use HasFactory;

    public const WEEKS_COUNTS = [1, 2, 3];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'weeks_count' => 'integer',
            'start_date' => 'date',
            'active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Laboratory, $this>
     */
    public function laboratory(): BelongsTo
    {
        return $this->belongsTo(Laboratory::class);
    }

    /**
     * @return HasMany<RotationWeek, $this>
     */
    public function weeks(): HasMany
    {
        return $this->hasMany(RotationWeek::class);
    }

    /**
     * @return HasManyThrough<RotationAssignment, RotationWeek, $this>
     */
    public function assignments(): HasManyThrough
    {
        return $this->hasManyThrough(RotationAssignment::class, RotationWeek::class);
    }

    /**
     * @return HasMany<Schedule, $this>
     */
    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class);
    }
}
