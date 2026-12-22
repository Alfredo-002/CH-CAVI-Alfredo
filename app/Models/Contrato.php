<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Contrato extends Model
{
    use SoftDeletes;

    public const TIPOS = [
        'Obra determinada',
        'Período de prueba',
        'Tiempo determinado',
        'Período de inducción',
        'Anexo de contrato',
        'BASE',
        'Trabajo eventual',
    ];

    protected $table = 'contratos';

    protected $fillable = [
        'trabajador_id',
        'tipo',
        'fecha_inicio',
        'fecha_termino',
        'fecha_registro',
        'documento_path',
    ];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'fecha_termino' => 'date',
            'fecha_registro' => 'date',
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
