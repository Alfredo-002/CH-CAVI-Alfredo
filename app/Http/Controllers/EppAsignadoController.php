<?php

namespace App\Http\Controllers;

use App\Actions\AssignEppToWorker;
use App\Http\Requests\StoreEppAsignadoRequest;
use App\Http\Requests\UpdateEppAsignadoRequest;
use App\Models\EppAsignado;
use Illuminate\Http\Request;

class EppAsignadoController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(EppAsignado::class, 'eppAsignado');
    }

    public function index(Request $request)
    {
        return response()->json(
            $this->filterByWorker(
                EppAsignado::query()->with(['trabajador', 'equipoSeguridad', 'inventarioEpp']),
                $request,
            )->get()
        );
    }

    public function store(StoreEppAsignadoRequest $request, AssignEppToWorker $assignEpp)
    {
        $validated = $request->validated();

        return response()->json(
            $assignEpp->execute(
                $validated['trabajador_id'],
                $validated['equipo_epp_id'],
                $validated['inventario_epp_id'],
            )->load(['trabajador', 'equipoSeguridad', 'inventarioEpp']),
            201
        );
    }

    public function show(EppAsignado $eppAsignado)
    {
        return response()->json($eppAsignado->load(['trabajador', 'equipoSeguridad', 'inventarioEpp']));
    }

    public function update(UpdateEppAsignadoRequest $request, EppAsignado $eppAsignado)
    {
        $eppAsignado->update($request->validated());

        return response()->json($eppAsignado->load(['trabajador', 'equipoSeguridad', 'inventarioEpp']));
    }

    public function destroy(EppAsignado $eppAsignado)
    {
        $eppAsignado->delete();

        return response()->noContent();
    }
}
