<?php

namespace App\Models;

use Database\Factories\EmployeeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * user_id est volontairement absent de la liste fillable : la liaison à un
 * compte utilisateur ne doit jamais passer par une assignation de masse
 * (formulaire employé standard) mais uniquement par EmployeeService::linkUserAccount().
 */
#[Fillable([
    'laboratory_id',
    'profile_id',
    'employee_number',
    'first_name',
    'last_name',
    'email',
    'phone',
    'address',
    'postal_code',
    'city',
    'hire_date',
    'contract_hours_week',
    'employment_type',
    'active',
])]
class Employee extends Model
{
    /** @use HasFactory<EmployeeFactory> */
    use HasFactory;

    public const CDI = 'cdi';

    public const CDD = 'cdd';

    public const TEMPS_PARTIEL = 'temps_partiel';

    public const AUTRE = 'autre';

    public const EMPLOYMENT_TYPES = [
        self::CDI,
        self::CDD,
        self::TEMPS_PARTIEL,
        self::AUTRE,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'hire_date' => 'date',
            'contract_hours_week' => 'integer',
            'active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Laboratory, $this>
     */
    public function laboratory(): BelongsTo
    {
        return $this->belongsTo(Laboratory::class);
    }

    /**
     * @return BelongsTo<Profile, $this>
     */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    /**
     * @return BelongsToMany<Skill, $this>
     */
    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class)
            ->using(EmployeeSkill::class)
            ->withPivot(['level', 'valid_from', 'valid_until'])
            ->withTimestamps();
    }

    /**
     * @return HasMany<EmployeeAvailability, $this>
     */
    public function availabilities(): HasMany
    {
        return $this->hasMany(EmployeeAvailability::class);
    }

    /**
     * @return HasMany<Absence, $this>
     */
    public function absences(): HasMany
    {
        return $this->hasMany(Absence::class);
    }

    /**
     * @return HasMany<RotationAssignment, $this>
     */
    public function rotationAssignments(): HasMany
    {
        return $this->hasMany(RotationAssignment::class);
    }

    /**
     * @return HasMany<ScheduleAssignment, $this>
     */
    public function scheduleAssignments(): HasMany
    {
        return $this->hasMany(ScheduleAssignment::class);
    }

    public function fullName(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }
}
