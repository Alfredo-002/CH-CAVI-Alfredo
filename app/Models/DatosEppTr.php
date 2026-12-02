<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DatosEppTr extends Model
{
    protected $table = 'datos_epp_trs';

    protected $fillable = [
        'trabajador_id',
        'talla_zapatos',
        'talla_overol',
        'talla_camisa',
        'talla_pantalon',
        'talla_chaleco',
        'talla_guantes',
    ];

    public function trabajador(): BelongsTo
    {
        return $this->belongsTo(Trabajador::class);
    }
}
