<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class EquipoElectronico extends Model
{
    use SoftDeletes;

    protected $table = 'equipos_electronicos';

    protected $fillable = [
        'obra_id',
        'act_ina',
        'marca',
        'modelo',
        'no_serie',
        'procesador',
        'color',
        'hd',
        'ram',
        'os',
        'fecha_alta',
        'foto',
        'costos',
        'tipo_dispositivo',
    ];

    protected static function booted(): void
    {
        static::creating(function (EquipoElectronico $equipo): void {
            $equipo->funcionalidad ??= '';
            $equipo->estatus ??= '';
        });
    }

    protected function casts(): array
    {
        return [
            'fecha_alta' => 'date',
            'costos' => 'decimal:0',
        ];
    }

    public function obra(): BelongsTo
    {
        return $this->belongsTo(Obra::class);
    }

    public function asignaciones(): HasMany
    {
        return $this->hasMany(EquipoAsignado::class);
    }

    public function fallas(): HasMany
    {
        return $this->hasMany(FallaEquipoElectronico::class);
    }

    public function incidenciasPatrimoniales(): HasMany
    {
        return $this->hasMany(IncidenciaEquipoElectronico::class);
    }

    public function incidenciaPatrimonialActual(): HasOne
    {
        return $this->hasOne(IncidenciaEquipoElectronico::class)
            ->latestOfMany('fecha');
    }

    public function getIncidenciaPatrimonialEstadoAttribute(): string
    {
        $incidenciaActual = $this->incidenciaPatrimonialActual;

        if ($incidenciaActual !== null) {
            return $incidenciaActual->estado_label;
        }

        return match (mb_strtolower(trim((string) $this->robo_ext))) {
            'robo', 'robado' => 'Robado',
            'extravio', 'extravío', 'extraviado' => 'Extraviado',
            '', 'no', 'ninguno', 'sin incidencia' => 'Sin incidencia',
            default => 'Registro legado por revisar',
        };
    }
}
