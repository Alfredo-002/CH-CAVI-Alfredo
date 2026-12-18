<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class MovimientoAfiliatorio extends Model
{
    use SoftDeletes;

    public const TIPOS = [
        'Alta',
        'Baja',
        'Modificación salarial',
        'Reingreso',
        'Cambio de empresa',
    ];

    protected $table = 'movimientos_afiliatorios';

    protected $fillable = [
        'trabajador_id',
        'empresa_id',
        'tipo',
        'fecha_movimiento',
        'registro_patronal',
        'salario',
        'observaciones',
    ];

    protected function casts(): array
    {
        return [
            'fecha_movimiento' => 'date',
            'salario' => 'decimal:2',
        ];
    }

    public function trabajador(): BelongsTo
    {
        return $this->belongsTo(Trabajador::class);
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }
}
