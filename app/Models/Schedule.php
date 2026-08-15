<?php

namespace App\Models;

use Database\Factories\ScheduleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'laboratory_id', 'rotation_id', 'start_date', 'end_date', 'status', 'version',
    'previous_version_id', 'generated_at', 'validated_at', 'locked_at', 'created_by', 'validated_by',
])]
class Schedule extends Model
{
    /** @use HasFactory<ScheduleFactory> */
    use HasFactory;

    public const STATUS_BROUILLON = 'brouillon';

    public const STATUS_PREVISIONNEL = 'previsionnel';

    public const STATUS_MODIFIE = 'modifie';

    public const STATUS_VALIDE = 'valide';

    public const STATUS_VERROUILLE = 'verrouille';

    public const STATUSES = [
        self::STATUS_BROUILLON,
        self::STATUS_PREVISIONNEL,
        self::STATUS_MODIFIE,
        self::STATUS_VALIDE,
        self::STATUS_VERROUILLE,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'version' => 'integer',
            'generated_at' => 'datetime',
            'validated_at' => 'datetime',
            'locked_at' => 'datetime',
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
     * @return BelongsTo<Rotation, $this>
     */
    public function rotation(): BelongsTo
    {
        return $this->belongsTo(Rotation::class);
    }

    /**
     * @return BelongsTo<Schedule, $this>
     */
    public function previousVersion(): BelongsTo
    {
        return $this->belongsTo(Schedule::class, 'previous_version_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function validatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    /**
     * @return HasMany<ScheduleAssignment, $this>
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(ScheduleAssignment::class);
    }

    /**
     * @return HasMany<PlanningChangeLog, $this>
     */
    public function changeLogs(): HasMany
    {
        return $this->hasMany(PlanningChangeLog::class);
    }
}
