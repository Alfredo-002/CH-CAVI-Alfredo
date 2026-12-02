<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Candidato extends Model
{
    protected $table = 'candidatos';

    protected $fillable = [
        'nombre',
        'apellido_paterno',
        'apellido_materno',
        'sexo',
        'curp',
        'rfc',
        'telefono',
        'correo',
    ];

    public function postulaciones(): HasMany
    {
        return $this->hasMany(Postulacion::class);
    }
}
