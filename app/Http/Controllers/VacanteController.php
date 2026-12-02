<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreVacanteRequest;
use App\Http\Requests\UpdateVacanteRequest;
use App\Models\Vacante;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class VacanteController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Vacante::class);
        $filters = Validator::make($request->query(), [
            'estado' => ['sometimes', Rule::in(['abierta', 'cubierta', 'cancelada'])],
            'gerencia_id' => ['sometimes', 'integer', 'exists:gerencias,id'],
            'departamento_id' => ['sometimes', 'integer', 'exists:departamentos,id'],
            'puesto_id' => ['sometimes', 'integer', 'exists:puestos,id'],
            'obra_id' => ['sometimes', 'integer', 'exists:obras,id'],
        ])->validate();

        $query = Vacante::query()->with(['puesto', 'departamento', 'gerencia', 'obra']);
        foreach (['estado', 'gerencia_id', 'departamento_id', 'puesto_id', 'obra_id'] as $filter) {
            if (isset($filters[$filter])) {
                $query->where($filter, $filters[$filter]);
            }
        }

        return response()->json($query->latest('fecha_apertura')->paginate(15)->withQueryString());
    }

    public function store(StoreVacanteRequest $request)
    {
        $this->authorize('create', Vacante::class);
        $vacante = Vacante::create($request->validated());
        return response()->json($vacante->load(['puesto', 'departamento', 'gerencia', 'obra']), 201);
    }

    public function show(Vacante $vacante)
    {
        $this->authorize('view', $vacante);
        return response()->json($vacante->load(['puesto', 'departamento', 'gerencia', 'obra']));
    }

    public function update(UpdateVacanteRequest $request, Vacante $vacante)
    {
        $this->authorize('update', $vacante);
        $vacante->update($request->validated());
        return response()->json($vacante->load(['puesto', 'departamento', 'gerencia', 'obra']));
    }

    public function destroy(Vacante $vacante)
    {
        $this->authorize('delete', $vacante);
        $vacante->update(['estado' => 'cancelada']);
        return response()->noContent();
    }
}
