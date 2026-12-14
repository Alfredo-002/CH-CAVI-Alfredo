<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class FallaEquipoElectronico extends Model
{
    use SoftDeletes;

    protected $table = 'fallas_equipo_electronico';

    protected $fillable = [
        'equipo_electronico_id',
        'falla',
        'descripcion',
        'fecha',
        'solucionado',
        'fecha_solucion',
        'solucion',
    ];

    protected function casts(): array
    {
        return [
            'fecha'          => 'date',
            'solucionado'    => 'boolean',
            'fecha_solucion' => 'date',
        ];
    }

    // ── Scopes ─────────────────────────────────────────────────────────

    /** Fallas pendientes: aún no solucionadas. */
    public function scopePendiente(Builder $query): Builder
    {
        return $query->where('solucionado', false);
    }

    /** Fallas solucionadas: ya tienen resolución registrada. */
    public function scopeSolucionada(Builder $query): Builder
    {
        return $query->where('solucionado', true);
    }

    // ── Relaciones ─────────────────────────────────────────────────────

    public function equipoElectronico(): BelongsTo
    {
        return $this->belongsTo(EquipoElectronico::class);
    }
}
