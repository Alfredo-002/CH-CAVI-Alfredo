<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePostulacionRequest;
use App\Http\Requests\UpdatePostulacionRequest;
use App\Models\Postulacion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class PostulacionController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Postulacion::class);
        $filters = Validator::make($request->query(), [
            'vacante_id' => ['sometimes', 'integer', 'exists:vacantes,id'],
            'candidato_id' => ['sometimes', 'integer', 'exists:candidatos,id'],
            'estado' => ['sometimes', Rule::in(['recibido', 'revision', 'entrevista', 'seleccionado', 'rechazado'])],
        ])->validate();

        $query = Postulacion::query()->with(['candidato', 'vacante']);
        foreach (['vacante_id', 'candidato_id', 'estado'] as $filter) {
            if (isset($filters[$filter])) {
                $query->where($filter, $filters[$filter]);
            }
        }
        return response()->json($query->latest('fecha_postulacion')->paginate(15)->withQueryString());
    }

    public function store(StorePostulacionRequest $request)
    {
        $this->authorize('create', Postulacion::class);
        $postulacion = Postulacion::create($request->validated());
        return response()->json($postulacion->load(['candidato', 'vacante']), 201);
    }

    public function show(Postulacion $postulacion)
    {
        $this->authorize('view', $postulacion);
        return response()->json($postulacion->load(['candidato', 'vacante']));
    }

    public function update(UpdatePostulacionRequest $request, Postulacion $postulacion)
    {
        $this->authorize('update', $postulacion);
        $postulacion->update($request->validated());
        return response()->json($postulacion->load(['candidato', 'vacante']));
    }

    public function destroy(Postulacion $postulacion)
    {
        $this->authorize('delete', $postulacion);
        $postulacion->delete();
        return response()->noContent();
    }
}
