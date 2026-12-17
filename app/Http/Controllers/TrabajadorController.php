<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTrabajadorRequest;
use App\Http\Requests\UpdateTrabajadorRequest;
use App\Models\Trabajador;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class TrabajadorController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Trabajador::class);

        $filters = Validator::make($request->query(), [
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            'sexo' => ['sometimes', 'nullable', Rule::in(['hombre', 'mujer'])],
            'tipo_sangre_id' => ['sometimes', 'nullable', 'integer', 'exists:tipo_sangres,id'],
            'lugar_nacimiento' => ['sometimes', 'nullable', 'string', 'max:150'],
            'sort' => [
                'sometimes',
                'string',
                Rule::in([
                    'id',
                    'nt',
                    'nombre',
                    'apellido_paterno',
                    'apellido_materno',
                    'curp',
                    'rfc',
                    'fecha_nacimiento',
                    'created_at',
                ]),
            ],
            'direction' => ['sometimes', 'string', Rule::in(['asc', 'desc'])],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ])->validate();

        $query = Trabajador::query()->with('tipoSangre');

        if (isset($filters['search']) && $filters['search'] !== '') {
            $search = $filters['search'];
            $query->where(function ($query) use ($search): void {
                foreach ([
                    'nt',
                    'nombre',
                    'apellido_paterno',
                    'apellido_materno',
                    'curp',
                    'rfc',
                    'lugar_nacimiento',
                ] as $column) {
                    $query->orWhere($column, 'like', "%{$search}%");
                }
            });
        }

        foreach (['sexo', 'tipo_sangre_id', 'lugar_nacimiento'] as $filter) {
            if (isset($filters[$filter])) {
                $query->where($filter, $filters[$filter]);
            }
        }

        $sort = $filters['sort'] ?? 'nombre';
        $direction = $filters['direction'] ?? 'asc';

        $paginator = $query
            ->orderBy($sort, $direction)
            ->orderBy('id')
            ->paginate($filters['per_page'] ?? 15)
            ->withQueryString();

        if ($request->user()?->gerencia?->nombre === \App\Models\Gerencia::CONSULTA_GLOBAL
            && ! $request->user()->canAccess('datos_personales', 'view')) {
            $paginator->getCollection()->transform(function (Trabajador $trabajador): Trabajador {
                $trabajador->makeHidden(['curp', 'rfc', 'nss', 'fecha_nacimiento', 'lugar_nacimiento', 'tipo_sangre_id']);
                return $trabajador;
            });
        }

        return response()->json($paginator);
    }

    public function store(StoreTrabajadorRequest $request)
    {
        $this->authorize('create', Trabajador::class);

        $trabajador = Trabajador::create($request->validated());

        return response()->json(
            $trabajador->load(['tipoSangre', 'empresa']),
            201
        );
    }

    public function show(Trabajador $trabajador)
    {
        $this->authorize('view', $trabajador);
        $trabajador->load(['tipoSangre', 'empresa']);

        if (auth()->user()?->gerencia?->nombre === \App\Models\Gerencia::CONSULTA_GLOBAL
            && ! auth()->user()->canAccess('datos_personales', 'view')) {
            $trabajador->makeHidden(['curp', 'rfc', 'nss', 'fecha_nacimiento', 'lugar_nacimiento', 'tipo_sangre_id']);
        }

        return response()->json($trabajador);
    }

    public function update(UpdateTrabajadorRequest $request, Trabajador $trabajador)
    {
        $this->authorize('update', $trabajador);

        $trabajador->update($request->validated());

        return response()->json(
            $trabajador->load('tipoSangre')
        );
    }

    public function destroy(Trabajador $trabajador)
    {
        $this->authorize('delete', $trabajador);

        $trabajador->delete();

        return response()->noContent();
    }
}
