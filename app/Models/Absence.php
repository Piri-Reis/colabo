<?php

namespace App\Models;

use Database\Factories\AbsenceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['employee_id', 'type', 'start_datetime', 'end_datetime', 'status', 'comment'])]
class Absence extends Model
{
    /** @use HasFactory<AbsenceFactory> */
    use HasFactory;

    public const TYPE_CONGE = 'conge';

    public const TYPE_MALADIE = 'maladie';

    public const TYPE_FORMATION = 'formation';

    public const TYPE_ABSENCE_EXCEPTIONNELLE = 'absence_exceptionnelle';

    public const TYPE_AUTRE = 'autre';

    public const TYPES = [
        self::TYPE_CONGE,
        self::TYPE_MALADIE,
        self::TYPE_FORMATION,
        self::TYPE_ABSENCE_EXCEPTIONNELLE,
        self::TYPE_AUTRE,
    ];

    public const STATUS_DEMANDE = 'demande';

    public const STATUS_VALIDE = 'valide';

    public const STATUS_REFUSE = 'refuse';

    public const STATUS_ANNULE = 'annule';

    public const STATUSES = [
        self::STATUS_DEMANDE,
        self::STATUS_VALIDE,
        self::STATUS_REFUSE,
        self::STATUS_ANNULE,
    ];

    /**
     * Statuts considérés comme occupant effectivement le planning de
     * l'employé (utilisés pour la détection de chevauchement).
     */
    public const ACTIVE_STATUSES = [
        self::STATUS_DEMANDE,
        self::STATUS_VALIDE,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_datetime' => 'datetime',
            'end_datetime' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Employee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * @param  Builder<Absence>  $query
     * @return Builder<Absence>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', self::ACTIVE_STATUSES);
    }

    /**
     * @param  Builder<Absence>  $query
     * @return Builder<Absence>
     */
    public function scopeOverlapping(Builder $query, string $start, string $end): Builder
    {
        return $query->where('start_datetime', '<', $end)
            ->where('end_datetime', '>', $start);
    }
}
