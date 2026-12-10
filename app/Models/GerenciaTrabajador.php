<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GerenciaTrabajador extends Model
{
    protected $table = 'gerencia_trabajadores';

    protected $fillable = ['nombre'];

    public function historialesTrabajador(): HasMany
    {
        return $this->hasMany(HistorialTrabajador::class, 'gerencia_trabajador_id');
    }
}
