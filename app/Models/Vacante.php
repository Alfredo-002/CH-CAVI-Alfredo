<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Vacante extends Model
{
    use SoftDeletes;

    protected $table = 'vacantes';

    protected $fillable = [
        'puesto_id',
        'departamento_id',
        'gerencia_id',
        'obra_id',
        'titulo',
        'descripcion',
        'cantidad_vacantes',
        'fecha_apertura',
        'fecha_cierre',
        'estado',
    ];

    protected function casts(): array
    {
        return [
            'cantidad_vacantes' => 'integer',
            'fecha_apertura' => 'date',
            'fecha_cierre' => 'date',
        ];
    }

    public function puesto(): BelongsTo
    {
        return $this->belongsTo(Puesto::class);
    }

    public function departamento(): BelongsTo
    {
        return $this->belongsTo(Departamento::class);
    }

    public function gerencia(): BelongsTo
    {
        return $this->belongsTo(Gerencia::class);
    }

    public function obra(): BelongsTo
    {
        return $this->belongsTo(Obra::class);
    }

    public function postulaciones(): HasMany
    {
        return $this->hasMany(Postulacion::class);
    }
}
