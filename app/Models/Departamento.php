<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Departamento extends Model
{
    protected $table = 'departamentos';

    protected $fillable = ['nombre', 'activo'];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
        ];
    }

    public function historialesTrabajador(): HasMany
    {
        return $this->hasMany(HistorialTrabajador::class);
    }

    public function vacantes(): HasMany
    {
        return $this->hasMany(Vacante::class);
    }
}
