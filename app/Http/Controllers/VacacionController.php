<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreVacacionRequest;
use App\Http\Requests\UpdateVacacionRequest;
use App\Models\Vacacion;
use Illuminate\Http\Request;

class VacacionController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(Vacacion::class, 'vacacion');
    }

    public function index(Request $request)
    {
        return response()->json(
            $this->filterByWorker(Vacacion::query()->with('trabajador'), $request)->get()
        );
    }

    public function store(StoreVacacionRequest $request)
    {
        return response()->json(
            Vacacion::crearConFolio($request->validated())->load('trabajador'),
            201
        );
    }

    public function show(Vacacion $vacacion)
    {
        return response()->json($vacacion->load('trabajador'));
    }

    public function update(UpdateVacacionRequest $request, Vacacion $vacacion)
    {
        $vacacion->update($request->validated());

        return response()->json($vacacion->load('trabajador'));
    }

    public function destroy(Vacacion $vacacion)
    {
        $vacacion->delete();

        return response()->noContent();
    }
}
