<?php

namespace App\Services;

use App\Models\Vacacion;
use App\Models\VacacionDiaCuenta;
use App\Models\VacacionPeriodo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class VacacionScheduleService
{
    public function assertWithinAllowance(
        array $periods,
        array $accountDays,
        int $authorizedDays,
        string $fieldPrefix = '',
    ): void {
        $periodDays = 0;
        foreach ($periods as $period) {
            $start = $period['fecha_inicio'] ?? null;
            $end = $period['fecha_fin'] ?? null;
            if (! is_string($start) || ! is_string($end)) {
                continue;
            }

            $periodDays += (int) Carbon::parse($start)
                ->diffInDays(Carbon::parse($end)) + 1;
        }

        if ($periodDays + count($accountDays) > $authorizedDays) {
            throw ValidationException::withMessages([
                $fieldPrefix.'dias_autorizados' => 'Los días utilizados en períodos y días a cuenta superan el número autorizado.',
            ]);
        }
    }

    public function assertNoOverlap(
        int $workerId,
        array $periods,
        array $accountDays = [],
        ?int $exceptVacationId = null,
        string $fieldPrefix = '',
    ): void {
        $numberedPeriods = [];
        foreach ($periods as $number => $period) {
            foreach ($numberedPeriods as $previous) {
                if (
                    $period['fecha_inicio'] <= $previous['fecha_fin']
                    && $period['fecha_fin'] >= $previous['fecha_inicio']
                ) {
                    $field = $number === 1
                        ? $fieldPrefix.'fecha_inicio'
                        : $fieldPrefix.'periodos.'.$number.'.fecha_inicio';
                    throw ValidationException::withMessages([
                        $field => 'Los períodos de una misma vacación no pueden superponerse.',
                    ]);
                }
            }

            $numberedPeriods[$number] = $period;
        }

        $seenDays = [];
        foreach ($accountDays as $number => $date) {
            if (isset($seenDays[$date])) {
                throw ValidationException::withMessages([
                    $fieldPrefix.'dias_cuenta.'.$number => 'No puedes repetir una fecha en días a cuenta.',
                ]);
            }

            $seenDays[$date] = true;
            foreach ($numberedPeriods as $period) {
                if ($date >= $period['fecha_inicio'] && $date <= $period['fecha_fin']) {
                    throw ValidationException::withMessages([
                        $fieldPrefix.'dias_cuenta.'.$number => 'La fecha ya está incluida en un período vacacional.',
                    ]);
                }
            }
        }

        $existingVacations = Vacacion::query()
            ->where('trabajador_id', $workerId)
            ->when(
                $exceptVacationId !== null,
                fn (Builder $query): Builder => $query->where('id', '!=', $exceptVacationId),
            );
        $existingPeriods = VacacionPeriodo::query()
            ->where('trabajador_id', $workerId)
            ->when(
                $exceptVacationId !== null,
                fn (Builder $query): Builder => $query->where('vacacion_id', '!=', $exceptVacationId),
            );
        $existingAccountDays = VacacionDiaCuenta::query()
            ->where('trabajador_id', $workerId)
            ->when(
                $exceptVacationId !== null,
                fn (Builder $query): Builder => $query->where('vacacion_id', '!=', $exceptVacationId),
            );

        foreach ($periods as $number => $period) {
            $overlapsExistingVacation = (clone $existingVacations)
                ->whereDate('fecha_inicio', '<=', $period['fecha_fin'])
                ->whereDate('fecha_fin', '>=', $period['fecha_inicio'])
                ->exists();
            $overlapsExistingPeriod = (clone $existingPeriods)
                ->whereDate('fecha_inicio', '<=', $period['fecha_fin'])
                ->whereDate('fecha_fin', '>=', $period['fecha_inicio'])
                ->exists();
            $hasExistingAccountDay = (clone $existingAccountDays)
                ->whereBetween('fecha', [$period['fecha_inicio'], $period['fecha_fin']])
                ->exists();

            if ($overlapsExistingVacation || $overlapsExistingPeriod || $hasExistingAccountDay) {
                $field = $number === 1
                    ? $fieldPrefix.'fecha_inicio'
                    : $fieldPrefix.'periodos.'.$number.'.fecha_inicio';
                throw ValidationException::withMessages([
                    $field => 'El período se superpone con vacaciones o días a cuenta ya registrados para este trabajador.',
                ]);
            }
        }

        foreach ($accountDays as $number => $date) {
            $insideExistingVacation = (clone $existingVacations)
                ->whereDate('fecha_inicio', '<=', $date)
                ->whereDate('fecha_fin', '>=', $date)
                ->exists();
            $insideExistingPeriod = (clone $existingPeriods)
                ->whereDate('fecha_inicio', '<=', $date)
                ->whereDate('fecha_fin', '>=', $date)
                ->exists();
            $duplicateAccountDay = (clone $existingAccountDays)
                ->whereDate('fecha', $date)
                ->exists();

            if ($insideExistingVacation || $insideExistingPeriod || $duplicateAccountDay) {
                throw ValidationException::withMessages([
                    $fieldPrefix.'dias_cuenta.'.$number => 'La fecha ya está registrada en otro período o como día a cuenta.',
                ]);
            }
        }
    }
}
