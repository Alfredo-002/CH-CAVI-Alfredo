<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Query\Builder as QueryBuilder;

class HistorialTrabajador extends Model
{
    use SoftDeletes;

    protected $table = 'historial_trabajadores';

    protected $fillable = [
        'trabajador_id',
        'departamento_id',
        'obra_id',
        'puesto_id',
        'gerencia_id',
        'gerencia_trabajador_id',
        'fecha_inicio',
        'fecha_fin',
        'salario_base',
        'salario_diario',
        'registro_patronal',
        'activo',
        'correo_laboral',
    ];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
            'salario_base' => 'decimal:2',
            'salario_diario' => 'decimal:2',
            'activo' => 'boolean',
        ];
    }

    public function trabajador(): BelongsTo
    {
        return $this->belongsTo(Trabajador::class);
    }

    public function departamento(): BelongsTo
    {
        return $this->belongsTo(Departamento::class);
    }

    public function obra(): BelongsTo
    {
        return $this->belongsTo(Obra::class);
    }

    public function puesto(): BelongsTo
    {
        return $this->belongsTo(Puesto::class);
    }

    public function gerencia(): BelongsTo
    {
        return $this->belongsTo(Gerencia::class);
    }

    public function gerenciaTrabajador(): BelongsTo
    {
        return $this->belongsTo(GerenciaTrabajador::class, 'gerencia_trabajador_id');
    }

    public function cambiosSalariales(): HasMany
    {
        return $this->hasMany(CambioSalarial::class);
    }

    public function estaVigente(): bool
    {
        return $this->activo
            && $this->fecha_inicio !== null
            && ! $this->fecha_inicio->gt(today())
            && ($this->fecha_fin === null || ! $this->fecha_fin->lt(today()));
    }

    public function estaVencido(): bool
    {
        return $this->activo
            && $this->fecha_inicio !== null
            && ! $this->fecha_inicio->gt(today())
            && $this->fecha_fin !== null
            && $this->fecha_fin->lt(today());
    }

    public function estadoVigencia(): string
    {
        if (! $this->activo) {
            return 'Inactivo';
        }

        if ($this->fecha_inicio === null || $this->fecha_inicio->gt(today())) {
            return 'Próximo';
        }

        return $this->estaVencido() ? 'Vencido' : 'Activo';
    }

    public function getEstadoVigenciaAttribute(): string
    {
        return $this->estadoVigencia();
    }

    public function scopeVigente(Builder $query): Builder
    {
        $today = today()->toDateString();
        $startColumn = $query->qualifyColumn('fecha_inicio');
        $endColumn = $query->qualifyColumn('fecha_fin');

        return $query
            ->where($query->qualifyColumn('activo'), true)
            ->whereDate($startColumn, '<=', $today)
            ->where(function (Builder $query) use ($endColumn, $today): void {
                $query->whereNull($endColumn)
                    ->orWhereDate($endColumn, '>=', $today);
            });
    }

    public function scopeLatestEffective(Builder $query): Builder
    {
        $today = today()->toDateString();

        return $query
            ->whereDate('fecha_inicio', '<=', $today)
            ->whereNotExists(function (QueryBuilder $newer) use ($today): void {
                $newer->selectRaw('1')
                    ->from('historial_trabajadores as newer')
                    ->whereColumn('newer.trabajador_id', 'historial_trabajadores.trabajador_id')
                    ->whereNull('newer.deleted_at')
                    ->whereDate('newer.fecha_inicio', '<=', $today)
                    ->where(function (QueryBuilder $dateComparison): void {
                        $dateComparison->whereColumn(
                            'newer.fecha_inicio',
                            '>',
                            'historial_trabajadores.fecha_inicio',
                        )->orWhere(function (QueryBuilder $sameDate): void {
                            $sameDate->whereColumn(
                                'newer.fecha_inicio',
                                '=',
                                'historial_trabajadores.fecha_inicio',
                            )->whereColumn(
                                'newer.id',
                                '>',
                                'historial_trabajadores.id',
                            );
                        });
                    });
            });
    }

    public function scopeVencido(Builder $query): Builder
    {
        $today = today()->toDateString();

        return $query
            ->where($query->qualifyColumn('activo'), true)
            ->whereDate($query->qualifyColumn('fecha_inicio'), '<=', $today)
            ->whereDate($query->qualifyColumn('fecha_fin'), '<', $today);
    }

    public function scopeProximo(Builder $query): Builder
    {
        return $query
            ->where($query->qualifyColumn('activo'), true)
            ->whereDate($query->qualifyColumn('fecha_inicio'), '>', today()->toDateString());
    }

    public function scopeInactivo(Builder $query): Builder
    {
        return $query->where($query->qualifyColumn('activo'), false);
    }
}
