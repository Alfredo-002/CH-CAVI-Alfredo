<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Vacacion extends Model
{
    protected $table = 'vacaciones';

    protected $fillable = [
        'trabajador_id',
        'fecha_inicio',
        'fecha_fin',
        'fecha_regreso',
        'fecha_considerada',
        'anios_considerados',
        'dias_autorizados',
        'dias',
        'tipo',
        'folio',
    ];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
            'fecha_regreso' => 'date',
            'fecha_considerada' => 'date',
            'anios_considerados' => 'integer',
            'dias_autorizados' => 'integer',
            'dias' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Vacacion $vacacion): void {
            $vacacion->folio = static::siguienteFolio();
        });

        static::saving(function (Vacacion $vacacion): void {
            $fechaInicio = $vacacion->fecha_inicio;
            $fechaFin = $vacacion->fecha_fin;

            if ($fechaInicio === null || $fechaFin === null || $fechaFin->lt($fechaInicio)) {
                throw ValidationException::withMessages([
                    'fecha_fin' => 'La fecha fin debe ser igual o posterior a la fecha inicio.',
                ]);
            }

            $vacacion->dias = $fechaInicio->diffInDays($fechaFin) + 1;
        });
    }

    public function trabajador(): BelongsTo
    {
        return $this->belongsTo(Trabajador::class);
    }

    public function periodos(): HasMany
    {
        return $this->hasMany(VacacionPeriodo::class)->orderBy('numero');
    }

    public function diasCuenta(): HasMany
    {
        return $this->hasMany(VacacionDiaCuenta::class)->orderBy('numero');
    }

    public static function crearConFolio(array $attributes): static
    {
        for ($attempt = 0; $attempt < 20; $attempt++) {
            try {
                return DB::transaction(fn (): static => static::query()->create($attributes));
            } catch (QueryException $exception) {
                if (! static::esConflictoReintentable($exception) || $attempt === 19) {
                    throw $exception;
                }

                usleep(10000 * ($attempt + 1));
            }
        }

        throw new \LogicException('No fue posible asignar un folio único a la vacación.');
    }

    public function esProxima(): bool
    {
        return $this->fecha_inicio->isAfter(today());
    }

    public function estaEnCurso(): bool
    {
        return $this->fecha_inicio->lte(today())
            && $this->fecha_fin !== null
            && $this->fecha_fin->gte(today());
    }

    public function esHistorica(): bool
    {
        return $this->fecha_fin !== null && $this->fecha_fin->lt(today());
    }

    public function getEstadoVigenciaAttribute(): string
    {
        return match (true) {
            $this->esHistorica() => 'Finalizada',
            $this->estaEnCurso() => 'En curso',
            $this->esProxima() => 'Próxima',
            default => 'Sin fecha de fin',
        };
    }

    public function scopeProximas(Builder $query): Builder
    {
        return $query->whereDate('fecha_inicio', '>', today());
    }

    public function scopeEnCurso(Builder $query): Builder
    {
        return $query->whereDate('fecha_inicio', '<=', today())
            ->whereDate('fecha_fin', '>=', today());
    }

    public function scopeHistoricas(Builder $query): Builder
    {
        return $query->whereNotNull('fecha_fin')
            ->whereDate('fecha_fin', '<', today());
    }

    public function scopeOperativas(Builder $query): Builder
    {
        return $query->where(function (Builder $operativas): void {
            $operativas->proximas()
                ->orWhere(fn (Builder $enCurso): Builder => $enCurso->enCurso());
        });
    }

    private static function siguienteFolio(): string
    {
        $base = 'Vacacion/'.today()->format('d/m/Y');
        $folio = $base;
        $consecutivo = 2;

        while (static::query()->where('folio', $folio)->exists()) {
            $folio = $base.'/'.sprintf('%02d', $consecutivo);
            $consecutivo++;
        }

        return $folio;
    }

    private static function esConflictoReintentable(QueryException $exception): bool
    {
        $message = strtolower($exception->getMessage());

        return (
            str_contains($message, 'folio')
            && (
                str_contains($message, 'unique')
                || str_contains($message, 'duplicate')
            )
        )
            || str_contains($message, 'database is locked')
            || str_contains($message, 'deadlock')
            || str_contains($message, 'lock wait timeout');
    }
}
