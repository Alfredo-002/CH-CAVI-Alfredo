<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEquipoAsignadoRequest;
use App\Http\Requests\UpdateEquipoAsignadoRequest;
use App\Models\EquipoAsignado;
use Illuminate\Http\Request;

class EquipoAsignadoController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(EquipoAsignado::class, 'equipoAsignado');
    }

    public function index(Request $request)
    {
        return response()->json(
            $this->filterByWorker(
                EquipoAsignado::query()->with(['equipoElectronico', 'trabajador']),
                $request,
            )->get()
        );
    }

    public function store(StoreEquipoAsignadoRequest $request)
    {
        return response()->json(
            EquipoAsignado::create($request->validated())->load(['equipoElectronico', 'trabajador']),
            201
        );
    }

    public function show(EquipoAsignado $equipoAsignado)
    {
        return response()->json($equipoAsignado->load(['equipoElectronico', 'trabajador']));
    }

    public function update(UpdateEquipoAsignadoRequest $request, EquipoAsignado $equipoAsignado)
    {
        $equipoAsignado->update($request->validated());

        return response()->json($equipoAsignado->load(['equipoElectronico', 'trabajador']));
    }

    public function destroy(EquipoAsignado $equipoAsignado)
    {
        $equipoAsignado->delete();

        return response()->noContent();
    }
}
