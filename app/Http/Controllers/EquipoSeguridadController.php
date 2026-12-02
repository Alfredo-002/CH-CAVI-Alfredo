<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEquipoSeguridadRequest;
use App\Http\Requests\UpdateEquipoSeguridadRequest;
use App\Models\EquipoSeguridad;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EquipoSeguridadController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(EquipoSeguridad::class, 'equipoSeguridad');
    }

    public function index()
    {
        return response()->json(EquipoSeguridad::query()->get());
    }

    public function store(StoreEquipoSeguridadRequest $request)
    {
        return response()->json(EquipoSeguridad::create($request->validated()), 201);
    }

    public function show(EquipoSeguridad $equipoSeguridad)
    {
        return response()->json($equipoSeguridad);
    }

    public function update(UpdateEquipoSeguridadRequest $request, EquipoSeguridad $equipoSeguridad)
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated, $equipoSeguridad): void {
            $equipment = EquipoSeguridad::query()
                ->lockForUpdate()
                ->findOrFail($equipoSeguridad->id);

            if (
                array_key_exists('talla_requerida', $validated)
                && (
                    $equipment->inventarios()->exists()
                    || $equipment->asignaciones()->exists()
                )
                && $equipment->talla_requerida !== $validated['talla_requerida']
            ) {
                throw ValidationException::withMessages([
                    'talla_requerida' => 'No se puede cambiar el tipo de talla mientras existan entregas o variantes de inventario.',
                ]);
            }

            if (
                array_key_exists('tipo_epp', $validated)
                && $equipment->asignaciones()->exists()
                && $equipment->tipo_epp !== $validated['tipo_epp']
            ) {
                throw ValidationException::withMessages([
                    'tipo_epp' => 'No se puede cambiar el nombre de un EPP con entregas históricas.',
                ]);
            }

            $equipment->update($validated);
        });

        return response()->json($equipoSeguridad->fresh());
    }

    public function destroy(EquipoSeguridad $equipoSeguridad)
    {
        DB::transaction(function () use ($equipoSeguridad): void {
            $equipment = EquipoSeguridad::query()
                ->lockForUpdate()
                ->findOrFail($equipoSeguridad->id);

            if ($equipment->asignaciones()->exists() || $equipment->inventarios()->exists()) {
                $this->authorize('update', $equipment);
                $equipment->update(['activo' => false]);

                return;
            }

            $equipment->delete();
        });

        return response()->noContent();
    }
}
