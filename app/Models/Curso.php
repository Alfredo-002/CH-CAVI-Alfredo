<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Curso extends Model
{
    protected $table = 'cursos';

    protected $fillable = [
        'trabajador_id',
        'curso_catalogo_id',
        'seccion',
        'tema',
        'tipo',
        'instructor',
        'fecha',
        'fecha_inicio',
        'fecha_fin',
        'vigencia',
        'constancia_path',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
            'vigencia' => 'date',
        ];
    }

    public function getEstadoVigenciaAttribute(): string
    {
        if ($this->vigencia === null) {
            return 'Sin vigencia definida';
        }

        return $this->vigencia->lt(today()) ? 'Vencida' : 'Vigente';
    }

    public function getFechaRegistroAttribute(): mixed
    {
        return $this->fecha ?? $this->created_at;
    }

    public function trabajador(): BelongsTo
    {
        return $this->belongsTo(Trabajador::class);
    }

    public function catalogo(): BelongsTo
    {
        return $this->belongsTo(CursoCatalogo::class, 'curso_catalogo_id');
    }
}
