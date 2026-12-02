<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCandidatoRequest;
use App\Http\Requests\UpdateCandidatoRequest;
use App\Models\Candidato;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CandidatoController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Candidato::class);
        $filters = Validator::make($request->query(), [
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
        ])->validate();

        $query = Candidato::query()->withCount('postulaciones');
        if (($search = $filters['search'] ?? null) !== null && $search !== '') {
            $query->where(function ($query) use ($search): void {
                foreach (['nombre', 'apellido_paterno', 'apellido_materno', 'curp', 'correo'] as $column) {
                    $query->orWhere($column, 'like', "%{$search}%");
                }
            });
        }

        return response()->json($query->orderBy('apellido_paterno')->orderBy('nombre')->paginate(15)->withQueryString());
    }

    public function store(StoreCandidatoRequest $request)
    {
        $this->authorize('create', Candidato::class);
        return response()->json(Candidato::create($request->validated()), 201);
    }

    public function show(Candidato $candidato)
    {
        $this->authorize('view', $candidato);
        return response()->json($candidato->loadCount('postulaciones'));
    }

    public function update(UpdateCandidatoRequest $request, Candidato $candidato)
    {
        $this->authorize('update', $candidato);
        $candidato->update($request->validated());
        return response()->json($candidato->loadCount('postulaciones'));
    }

    public function destroy(Candidato $candidato)
    {
        $this->authorize('delete', $candidato);
        $candidato->delete();
        return response()->noContent();
    }
}
