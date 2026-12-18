<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Empresa extends Model
{
    protected $fillable = [
        'razon_social',
        'rfc',
        'dom_fiscal',
    ];

    public function trabajadores(): HasMany
    {
        return $this->hasMany(Trabajador::class);
    }

    public function movimientosAfiliatorios(): HasMany
    {
        return $this->hasMany(MovimientoAfiliatorio::class);
    }
}
