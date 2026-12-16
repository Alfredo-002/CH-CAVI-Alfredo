<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CambioSalarial extends Model
{
    protected $table = 'cambios_salariales';

    protected $fillable = [
        'historial_trabajador_id',
        'user_id',
        'salario_base_anterior',
        'salario_diario_anterior',
        'salario_base_nuevo',
        'salario_diario_nuevo',
        'fecha_efectiva',
        'observaciones',
    ];

    protected function casts(): array
    {
        return [
            'salario_base_anterior' => 'decimal:2',
            'salario_diario_anterior' => 'decimal:2',
            'salario_base_nuevo' => 'decimal:2',
            'salario_diario_nuevo' => 'decimal:2',
            'fecha_efectiva' => 'date',
        ];
    }

    public function historialTrabajador(): BelongsTo
    {
        return $this->belongsTo(HistorialTrabajador::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
