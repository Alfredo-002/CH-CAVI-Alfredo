<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Contrato extends Model
{
    use SoftDeletes;

    public const TIPOS = [
        'Indeterminado',
        'Temporal',
    ];

    protected $table = 'contratos';

    protected $fillable = [
        'trabajador_id',
        'tipo',
        'fecha_inicio',
        'fecha_termino',
    ];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'fecha_termino' => 'date',
        ];
    }

    public function trabajador(): BelongsTo
    {
        return $this->belongsTo(Trabajador::class);
    }

    public function getEstadoVigenciaAttribute(): string
    {
        if ($this->fecha_inicio === null) {
            return 'Sin fecha';
        }

        if ($this->fecha_inicio->gt(today())) {
            return 'Próximo';
        }

        if ($this->fecha_termino !== null && $this->fecha_termino->lt(today())) {
            return 'Vencido';
        }

        return 'Vigente';
    }
}
