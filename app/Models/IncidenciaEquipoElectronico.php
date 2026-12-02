<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IncidenciaEquipoElectronico extends Model
{
    protected $table = 'incidencias_equipos_electronicos';

    protected $fillable = [
        'equipo_electronico_id',
        'tipo',
        'fecha',
        'observaciones',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
        ];
    }

    public function equipoElectronico(): BelongsTo
    {
        return $this->belongsTo(EquipoElectronico::class);
    }

    public function getTipoLabelAttribute(): string
    {
        return match ($this->tipo) {
            'robo' => 'Robo',
            'extravío' => 'Extravío',
            default => 'Tipo desconocido',
        };
    }

    public function getEstadoLabelAttribute(): string
    {
        return match ($this->tipo) {
            'robo' => 'Robado',
            'extravío' => 'Extraviado',
            default => 'Incidencia desconocida',
        };
    }
}
