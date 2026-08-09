<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['laboratory_id', 'start_datetime', 'end_datetime', 'type', 'reason'])]
class LaboratoryClosure extends Model
{
    public const JOUR_FERIE = 'jour_ferie';

    public const FERMETURE_EXCEPTIONNELLE = 'fermeture_exceptionnelle';

    public const FERMETURE_ANNUELLE = 'fermeture_annuelle';

    public const AUTRE = 'autre';

    public const TYPES = [
        self::JOUR_FERIE,
        self::FERMETURE_EXCEPTIONNELLE,
        self::FERMETURE_ANNUELLE,
        self::AUTRE,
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
     * @return BelongsTo<Laboratory, $this>
     */
    public function laboratory(): BelongsTo
    {
        return $this->belongsTo(Laboratory::class);
    }
}
