<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VacacionPeriodo extends Model
{
    protected $table = 'vacacion_periodos';

    protected $fillable = [
        'vacacion_id',
        'trabajador_id',
        'numero',
        'fecha_inicio',
        'fecha_fin',
        'fecha_regreso',
    ];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
            'fecha_regreso' => 'date',
            'numero' => 'integer',
        ];
    }

    public function vacacion(): BelongsTo
    {
        return $this->belongsTo(Vacacion::class);
    }

    public function trabajador(): BelongsTo
    {
        return $this->belongsTo(Trabajador::class);
    }
}
