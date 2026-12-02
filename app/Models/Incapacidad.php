<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Incapacidad extends Model
{
    use SoftDeletes;

    protected $table = 'incapacidades';

    protected $fillable = [
        'trabajador_id',
        'tipo',
        'fecha_inicio',
        'fecha_termino',
    ];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'fecha_termino' => 'date',
        ];
    }

    public function trabajador(): BelongsTo
    {
        return $this->belongsTo(Trabajador::class);
    }

    public function estadoCalculado(): ?string
    {
        if ($this->fecha_inicio->gt(today())) {
            return null;
        }

        return $this->fecha_termino->gte(today()) ? 'Vigente' : 'Finalizada';
    }

    public function getEstadoCalculadoAttribute(): ?string
    {
        return $this->estadoCalculado();
    }

    public function getDuracionDiasAttribute(): int
    {
        return $this->fecha_inicio->diffInDays($this->fecha_termino) + 1;
    }

    public function scopeVigente(Builder $query): Builder
    {
        $today = today()->toDateString();

        return $query
            ->whereDate('fecha_inicio', '<=', $today)
            ->whereDate('fecha_termino', '>=', $today);
    }

    public function scopeFinalizada(Builder $query): Builder
    {
        return $query
            ->whereDate('fecha_inicio', '<=', today()->toDateString())
            ->whereDate('fecha_termino', '<', today()->toDateString());
    }

    public function scopeClasificable(Builder $query): Builder
    {
        return $query->whereDate('fecha_inicio', '<=', today()->toDateString());
    }

    public function scopeSuperpuestaCon(Builder $query, string $inicio, string $termino): Builder
    {
        return $query
            ->whereDate('fecha_inicio', '<=', $termino)
            ->whereDate('fecha_termino', '>=', $inicio);
    }
}
