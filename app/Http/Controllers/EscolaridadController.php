<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEscolaridadRequest;
use App\Http\Requests\UpdateEscolaridadRequest;
use App\Models\Escolaridad;
use Illuminate\Http\Request;

class EscolaridadController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(Escolaridad::class, 'escolaridad');
    }

    public function index(Request $request)
    {
        return response()->json(
            $this->filterByWorker(Escolaridad::query()->with('trabajador'), $request)->get()
        );
    }

    public function store(StoreEscolaridadRequest $request)
    {
        return response()->json(
            Escolaridad::create($request->validated())->load('trabajador'),
            201
        );
    }

    public function show(Escolaridad $escolaridad)
    {
        return response()->json($escolaridad->load('trabajador'));
    }

    public function update(UpdateEscolaridadRequest $request, Escolaridad $escolaridad)
    {
        $escolaridad->update($request->validated());

        return response()->json($escolaridad->load('trabajador'));
    }

    public function destroy(Escolaridad $escolaridad)
    {
        $escolaridad->delete();

        return response()->noContent();
    }
}
