<?php

namespace App\Models;

use Database\Factories\ReplacementFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['schedule_assignment_id', 'absent_employee_id', 'replacement_employee_id', 'reason', 'status', 'created_by'])]
class Replacement extends Model
{
    /** @use HasFactory<ReplacementFactory> */
    use HasFactory;

    public const STATUS_PROPOSE = 'propose';

    public const STATUS_ACCEPTE = 'accepte';

    public const STATUS_REFUSE = 'refuse';

    public const STATUS_ANNULE = 'annule';

    public const STATUSES = [
        self::STATUS_PROPOSE,
        self::STATUS_ACCEPTE,
        self::STATUS_REFUSE,
        self::STATUS_ANNULE,
    ];

    /**
     * @return BelongsTo<ScheduleAssignment, $this>
     */
    public function scheduleAssignment(): BelongsTo
    {
        return $this->belongsTo(ScheduleAssignment::class);
    }

    /**
     * @return BelongsTo<Employee, $this>
     */
    public function absentEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'absent_employee_id');
    }

    /**
     * @return BelongsTo<Employee, $this>
     */
    public function replacementEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'replacement_employee_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
