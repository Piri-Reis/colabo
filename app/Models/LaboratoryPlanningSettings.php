<?php

namespace App\Models;

use Database\Factories\LaboratoryPlanningSettingsFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['laboratory_id', 'min_rest_hours', 'max_weekly_hours_mode'])]
class LaboratoryPlanningSettings extends Model
{
    /** @use HasFactory<LaboratoryPlanningSettingsFactory> */
    use HasFactory;

    public const MODE_BLOQUANT = 'bloquant';

    public const MODE_ALERTE = 'alerte';

    public const MAX_WEEKLY_HOURS_MODES = [
        self::MODE_BLOQUANT,
        self::MODE_ALERTE,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'min_rest_hours' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Laboratory, $this>
     */
    public function laboratory(): BelongsTo
    {
        return $this->belongsTo(Laboratory::class);
    }
}
