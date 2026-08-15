<?php

namespace App\Models;

use Database\Factories\ScheduleAssignmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'schedule_id', 'employee_id', 'position_id', 'position_schedule_id', 'rotation_assignment_id',
    'date', 'start_time', 'end_time', 'is_rest_day', 'status', 'uncovered_reason', 'source', 'replacement_for_id',
])]
class ScheduleAssignment extends Model
{
    /** @use HasFactory<ScheduleAssignmentFactory> */
    use HasFactory;

    public const STATUS_PREVU = 'prevu';

    public const STATUS_CONFIRME = 'confirme';

    public const STATUS_ABSENT = 'absent';

    public const STATUS_REMPLACEMENT = 'remplacement';

    public const STATUS_NON_COUVERT = 'non_couvert';

    public const STATUSES = [
        self::STATUS_PREVU,
        self::STATUS_CONFIRME,
        self::STATUS_ABSENT,
        self::STATUS_REMPLACEMENT,
        self::STATUS_NON_COUVERT,
    ];

    public const SOURCE_AUTOMATIQUE = 'automatique';

    public const SOURCE_MANUEL = 'manuel';

    public const SOURCE_REMPLACEMENT = 'remplacement';

    public const SOURCES = [
        self::SOURCE_AUTOMATIQUE,
        self::SOURCE_MANUEL,
        self::SOURCE_REMPLACEMENT,
    ];

    /**
     * Codes courts des règles bloquantes de RULES.md §2, utilisés comme
     * uncovered_reason lorsque status est absent|non_couvert.
     */
    public const REASON_LABORATOIRE_FERME = 'laboratoire_ferme';

    public const REASON_JOUR_FERIE = 'jour_ferie';

    public const REASON_ABSENCE = 'absence';

    public const REASON_INDISPONIBILITE = 'indisponibilite';

    public const REASON_CHEVAUCHEMENT = 'chevauchement';

    public const REASON_REPOS_MINIMUM = 'repos_minimum';

    public const REASON_TEMPS_TRAVAIL_MAX = 'temps_travail_max';

    public const REASON_PROFIL_INCOMPATIBLE = 'profil_incompatible';

    public const REASON_COMPETENCE_MANQUANTE = 'competence_manquante';

    public const REASON_EFFECTIF_MINIMUM = 'effectif_minimum';

    public const UNCOVERED_REASONS = [
        self::REASON_LABORATOIRE_FERME,
        self::REASON_JOUR_FERIE,
        self::REASON_ABSENCE,
        self::REASON_INDISPONIBILITE,
        self::REASON_CHEVAUCHEMENT,
        self::REASON_REPOS_MINIMUM,
        self::REASON_TEMPS_TRAVAIL_MAX,
        self::REASON_PROFIL_INCOMPATIBLE,
        self::REASON_COMPETENCE_MANQUANTE,
        self::REASON_EFFECTIF_MINIMUM,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'start_time' => 'datetime',
            'end_time' => 'datetime',
            'is_rest_day' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Schedule, $this>
     */
    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class);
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

    /**
     * @return BelongsTo<RotationAssignment, $this>
     */
    public function rotationAssignment(): BelongsTo
    {
        return $this->belongsTo(RotationAssignment::class);
    }

    /**
     * @return BelongsTo<ScheduleAssignment, $this>
     */
    public function replacementFor(): BelongsTo
    {
        return $this->belongsTo(ScheduleAssignment::class, 'replacement_for_id');
    }

    /**
     * @return HasMany<Replacement, $this>
     */
    public function replacements(): HasMany
    {
        return $this->hasMany(Replacement::class);
    }
}
