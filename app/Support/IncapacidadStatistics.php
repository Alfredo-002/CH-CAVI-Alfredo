<?php

namespace App\Support;

use App\Models\Incapacidad;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class IncapacidadStatistics
{
    /**
     * @return array{incapacidades: int, dias: int, trabajadores: int}
     */
    public static function ultimosDoceMeses(?int $trabajadorId = null): array
    {
        $inicioPeriodo = today()->subMonths(12);
        $hoy = today();

        $incapacidades = Incapacidad::query()
            ->whereDate('fecha_inicio', '<=', $hoy->toDateString())
            ->whereDate('fecha_termino', '>=', $inicioPeriodo->toDateString())
            ->when(
                $trabajadorId !== null,
                fn ($query) => $query->where('trabajador_id', $trabajadorId),
            )
            ->get(['id', 'trabajador_id', 'fecha_inicio', 'fecha_termino']);

        $dias = $incapacidades
            ->groupBy('trabajador_id')
            ->sum(fn (Collection $records): int => self::diasUnicos($records, $inicioPeriodo, $hoy));

        return [
            'incapacidades' => $incapacidades->count(),
            'dias' => $dias,
            'trabajadores' => $incapacidades->pluck('trabajador_id')->unique()->count(),
        ];
    }

    private static function diasUnicos(Collection $records, Carbon $periodStart, Carbon $periodEnd): int
    {
        $intervals = $records
            ->map(fn (Incapacidad $incapacidad): array => [
                max($incapacidad->fecha_inicio->toDateString(), $periodStart->toDateString()),
                min($incapacidad->fecha_termino->toDateString(), $periodEnd->toDateString()),
            ])
            ->sortBy(fn (array $interval): string => $interval[0])
            ->values();

        $total = 0;
        $rangeStart = null;
        $rangeEnd = null;

        foreach ($intervals as [$start, $end]) {
            if ($rangeStart === null) {
                $rangeStart = Carbon::parse($start);
                $rangeEnd = Carbon::parse($end);

                continue;
            }

            $nextStart = Carbon::parse($start);
            if ($nextStart->lte($rangeEnd)) {
                $rangeEnd = max($rangeEnd, Carbon::parse($end));

                continue;
            }

            $total += $rangeStart->diffInDays($rangeEnd) + 1;
            $rangeStart = $nextStart;
            $rangeEnd = Carbon::parse($end);
        }

        if ($rangeStart !== null && $rangeEnd !== null) {
            $total += $rangeStart->diffInDays($rangeEnd) + 1;
        }

        return $total;
    }
}
