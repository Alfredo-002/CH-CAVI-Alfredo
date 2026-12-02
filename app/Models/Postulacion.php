<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Postulacion extends Model
{
    protected $table = 'postulaciones';

    protected $fillable = [
        'candidato_id',
        'vacante_id',
        'estado',
        'fecha_postulacion',
        'observaciones',
    ];

    protected function casts(): array
    {
        return [
            'fecha_postulacion' => 'datetime',
        ];
    }

    public function candidato(): BelongsTo
    {
        return $this->belongsTo(Candidato::class);
    }

    public function vacante(): BelongsTo
    {
        return $this->belongsTo(Vacante::class);
    }
}
