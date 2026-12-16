<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreHistorialTrabajadorRequest;
use App\Http\Requests\UpdateHistorialTrabajadorRequest;
use App\Models\HistorialTrabajador;
use Illuminate\Http\Request;

class HistorialTrabajadorController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', HistorialTrabajador::class);
        $records = $this->filterByWorker(
            HistorialTrabajador::query()
                ->with(['trabajador', 'departamento', 'obra', 'puesto', 'gerencia', 'gerenciaTrabajador']),
            $request,
        )->get();

        if ($request->user()?->gerencia?->nombre === \App\Models\Gerencia::CONSULTA_GLOBAL
            && ! $request->user()->canAccess('datos_personales', 'view')) {
            $records->each(function (HistorialTrabajador $record): void {
                $record->trabajador?->makeHidden(['curp', 'rfc', 'nss', 'fecha_nacimiento', 'lugar_nacimiento', 'tipo_sangre_id']);
            });
        }

        if ($request->user()?->gerencia?->nombre === \App\Models\Gerencia::CONSULTA_GLOBAL
            && ! $request->user()->canAccess('historial_laboral', 'view')) {
            $records->each(function (HistorialTrabajador $record): void {
                $record->makeHidden(['salario_base', 'salario_diario']);
            });
        }

        return response()->json($records);
    }

    public function store(StoreHistorialTrabajadorRequest $request)
    {
        $this->authorize('create', HistorialTrabajador::class);

        return response()->json(
            HistorialTrabajador::create($request->validated())
                ->load(['trabajador', 'departamento', 'obra', 'puesto', 'gerencia', 'gerenciaTrabajador']),
            201
        );
    }

    public function show(HistorialTrabajador $historialTrabajador)
    {
        $this->authorize('view', $historialTrabajador);

        return response()->json(
            $historialTrabajador->load(['trabajador', 'departamento', 'obra', 'puesto', 'gerencia', 'gerenciaTrabajador'])
        );
    }

    public function update(UpdateHistorialTrabajadorRequest $request, HistorialTrabajador $historialTrabajador)
    {
        $this->authorize('update', $historialTrabajador);

        $historialTrabajador->update($request->validated());

        return response()->json(
            $historialTrabajador->load(['trabajador', 'departamento', 'obra', 'puesto', 'gerencia', 'gerenciaTrabajador'])
        );
    }

    public function destroy(HistorialTrabajador $historialTrabajador)
    {
        $this->authorize('delete', $historialTrabajador);

        $historialTrabajador->delete();

        return response()->noContent();
    }
}
