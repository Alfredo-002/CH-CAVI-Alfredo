<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventarioEpp extends Model
{
    protected $table = 'inventario_epps';

    protected $fillable = [
        'equipo_seguridad_id',
        'talla',
        'existencia',
    ];

    protected function casts(): array
    {
        return [
            'existencia' => 'integer',
        ];
    }

    public function equipoSeguridad(): BelongsTo
    {
        return $this->belongsTo(EquipoSeguridad::class);
    }

    public function asignaciones(): HasMany
    {
        return $this->hasMany(EppAsignado::class);
    }
}
