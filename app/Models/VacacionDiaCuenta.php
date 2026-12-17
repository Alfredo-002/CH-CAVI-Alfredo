<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VacacionDiaCuenta extends Model
{
    protected $table = 'vacacion_dias_cuenta';

    protected $fillable = [
        'vacacion_id',
        'trabajador_id',
        'numero',
        'fecha',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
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
