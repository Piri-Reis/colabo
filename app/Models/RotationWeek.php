<?php

namespace App\Models;

use Database\Factories\RotationWeekFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['rotation_id', 'week_number'])]
class RotationWeek extends Model
{
    /** @use HasFactory<RotationWeekFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'week_number' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Rotation, $this>
     */
    public function rotation(): BelongsTo
    {
        return $this->belongsTo(Rotation::class);
    }

    /**
     * @return HasMany<RotationAssignment, $this>
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(RotationAssignment::class);
    }
}
