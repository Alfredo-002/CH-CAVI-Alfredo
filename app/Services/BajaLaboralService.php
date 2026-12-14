<?php

namespace App\Services;

use App\Models\EquipoAsignado;
use App\Models\HistorialTrabajador;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Libera las asignaciones electrónicas activas de un trabajador
 * al momento de registrarse su baja laboral efectiva.
 *
 * Reglas:
 * - Solo finaliza asignaciones cuya fecha_baja sea NULL (activas).
 * - Respeta la fecha efectiva de baja; no reemplaza la fecha histórica
 *   por today() si ya se registró una diferente.
 * - No puede registrar una fecha_baja anterior a la fecha_alta de la
 *   asignación. Si ocurre, reporta la inconsistencia sin modificar el
 *   registro afectado.
 * - No elimina registros de equipos ni de asignaciones.
 * - Debe ejecutarse dentro de una DB::transaction() externa.
 */
class BajaLaboralService
{
    /**
     * Libera todas las asignaciones electrónicas activas del trabajador.
     *
     * @param  int    $trabajadorId   ID del trabajador dado de baja.
     * @param  string $fechaBaja      Fecha efectiva de baja (Y-m-d).
     * @return array{
     *   liberadas: int,
     *   inconsistencias: list<array{equipo_asignado_id: int, equipo_electronico_id: int, fecha_alta: string, fecha_baja_propuesta: string}>
     * }
     */
    public function liberarEquipos(int $trabajadorId, string $fechaBaja): array
    {
        $fechaBajaCarbon = Carbon::parse($fechaBaja);

        $asignacionesActivas = EquipoAsignado::query()
            ->where('trabajador_id', $trabajadorId)
            ->whereNull('fecha_baja')
            ->lockForUpdate()
            ->get();

        $liberadas = 0;
        $inconsistencias = [];

        foreach ($asignacionesActivas as $asignacion) {
            // Si la fecha de baja propuesta es anterior a la fecha de alta,
            // no modificar el registro. Reportar la inconsistencia.
            if ($fechaBajaCarbon->lt($asignacion->fecha_alta)) {
                $inconsistencias[] = [
                    'equipo_asignado_id'       => $asignacion->id,
                    'equipo_electronico_id'    => $asignacion->equipo_electronico_id,
                    'fecha_alta'               => $asignacion->fecha_alta->toDateString(),
                    'fecha_baja_propuesta'     => $fechaBaja,
                ];

                continue;
            }

            $asignacion->update(['fecha_baja' => $fechaBaja]);
            $liberadas++;
        }

        return [
            'liberadas'       => $liberadas,
            'inconsistencias' => $inconsistencias,
        ];
    }

    /**
     * Verifica que el historial dado corresponde realmente a una baja efectiva.
     * Lanza LogicException si el historial no está cerrado (activo=false o fecha_fin pasada).
     */
    public function verificarBajaEfectiva(HistorialTrabajador $historial): void
    {
        $esBaja = ! $historial->activo
            || (
                $historial->fecha_fin !== null
                && $historial->fecha_fin->lte(today())
            );

        if (! $esBaja) {
            throw new LogicException(
                "El historial #{$historial->id} no representa una baja laboral efectiva."
            );
        }
    }
}
