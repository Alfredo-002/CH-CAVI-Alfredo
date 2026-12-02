<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreIncapacidadRequest;
use App\Http\Requests\UpdateIncapacidadRequest;
use App\Models\Incapacidad;
use App\Models\Trabajador;
use Illuminate\Http\Request;

class IncapacidadController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(Incapacidad::class, 'incapacidad');
    }

    public function index(Request $request)
    {
        $this->authorize('viewAny', Trabajador::class);

        return response()->json(
            $this->filterByWorker(Incapacidad::query()->with('trabajador'), $request)->get()
        );
    }

    public function store(StoreIncapacidadRequest $request)
    {
        $trabajador = Trabajador::query()->findOrFail($request->validated()['trabajador_id']);
        $this->authorize('view', $trabajador);

        return response()->json(
            Incapacidad::create($request->validated())->load('trabajador'),
            201
        );
    }

    public function show(Incapacidad $incapacidad)
    {
        $this->authorize('view', $incapacidad->trabajador);

        return response()->json($incapacidad->load('trabajador'));
    }

    public function update(UpdateIncapacidadRequest $request, Incapacidad $incapacidad)
    {
        $validated = $request->validated();
        $trabajador = Trabajador::query()->findOrFail(
            $validated['trabajador_id'] ?? $incapacidad->trabajador_id,
        );
        $this->authorize('view', $trabajador);
        $incapacidad->update($validated);

        return response()->json($incapacidad->load('trabajador'));
    }

    public function destroy(Incapacidad $incapacidad)
    {
        $incapacidad->delete();

        return response()->noContent();
    }
}
