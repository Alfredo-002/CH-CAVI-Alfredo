<?php

namespace App\Actions;

use App\Models\EppAsignado;
use App\Models\EquipoSeguridad;
use App\Models\HistorialTrabajador;
use App\Models\InventarioEpp;
use App\Models\Trabajador;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssignEppToWorker
{
    public function execute(int $workerId, int $equipmentId, int $inventoryId): EppAsignado
    {
        return DB::transaction(function () use ($workerId, $equipmentId, $inventoryId): EppAsignado {
            Trabajador::query()->lockForUpdate()->findOrFail($workerId);

            if (! HistorialTrabajador::query()
                ->where('trabajador_id', $workerId)
                ->latestEffective()
                ->vigente()
                ->exists()) {
                throw ValidationException::withMessages([
                    'assignmentWorkerId' => 'Solo se puede asignar EPP a trabajadores con historial laboral vigente.',
                ]);
            }

            $equipment = EquipoSeguridad::query()
                ->lockForUpdate()
                ->findOrFail($equipmentId);

            if (! $equipment->activo) {
                throw ValidationException::withMessages([
                    'assignmentEquipmentId' => 'El EPP está desactivado y no puede asignarse.',
                ]);
            }

            if (! in_array($equipment->talla_requerida, [
                'ninguna',
                'zapatos',
                'overol',
                'camisa',
                'pantalon',
                'chaleco',
                'guantes',
            ], true)) {
                throw ValidationException::withMessages([
                    'assignmentEquipmentId' => 'Configura la talla requerida del EPP antes de asignarlo.',
                ]);
            }

            $inventory = InventarioEpp::query()
                ->where('equipo_seguridad_id', $equipment->id)
                ->lockForUpdate()
                ->findOrFail($inventoryId);

            $requiresSize = $equipment->talla_requerida !== 'ninguna';
            if ($requiresSize !== filled($inventory->talla)) {
                throw ValidationException::withMessages([
                    'assignmentInventoryId' => 'La variante de inventario no coincide con la talla requerida del EPP.',
                ]);
            }

            if ($inventory->existencia < 1) {
                throw ValidationException::withMessages([
                    'assignmentInventoryId' => 'Existencia insuficiente.',
                ]);
            }

            $inventory->decrement('existencia');

            return EppAsignado::query()->create([
                'trabajador_id' => $workerId,
                'equipo_epp_id' => $equipment->id,
                'inventario_epp_id' => $inventory->id,
            ]);
        });
    }
}
