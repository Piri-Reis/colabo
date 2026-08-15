<?php

namespace App\Models;

use Database\Factories\LaboratoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['name', 'code', 'address', 'postal_code', 'city', 'phone', 'email', 'timezone', 'active'])]
class Laboratory extends Model
{
    /** @use HasFactory<LaboratoryFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<LaboratoryOpeningHour, $this>
     */
    public function openingHours(): HasMany
    {
        return $this->hasMany(LaboratoryOpeningHour::class);
    }

    /**
     * @return HasMany<LaboratoryClosure, $this>
     */
    public function closures(): HasMany
    {
        return $this->hasMany(LaboratoryClosure::class);
    }

    /**
     * @return HasMany<LaboratoryHolidayException, $this>
     */
    public function holidayExceptions(): HasMany
    {
        return $this->hasMany(LaboratoryHolidayException::class);
    }

    /**
     * @return HasMany<Position, $this>
     */
    public function positions(): HasMany
    {
        return $this->hasMany(Position::class);
    }

    /**
     * @return HasMany<Rotation, $this>
     */
    public function rotations(): HasMany
    {
        return $this->hasMany(Rotation::class);
    }

    /**
     * @return HasMany<Schedule, $this>
     */
    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class);
    }

    /**
     * @return HasOne<LaboratoryPlanningSettings, $this>
     */
    public function planningSettings(): HasOne
    {
        return $this->hasOne(LaboratoryPlanningSettings::class);
    }
}
