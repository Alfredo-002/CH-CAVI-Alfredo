<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreFallaEquipoElectronicoRequest;
use App\Http\Requests\UpdateFallaEquipoElectronicoRequest;
use App\Models\FallaEquipoElectronico;

class FallaEquipoElectronicoController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(FallaEquipoElectronico::class, 'fallaEquipoElectronico');
    }

    public function index()
    {
        return response()->json(
            FallaEquipoElectronico::query()->with('equipoElectronico')->get()
        );
    }

    public function store(StoreFallaEquipoElectronicoRequest $request)
    {
        return response()->json(
            FallaEquipoElectronico::create($request->validated())->load('equipoElectronico'),
            201
        );
    }

    public function show(FallaEquipoElectronico $fallaEquipoElectronico)
    {
        return response()->json($fallaEquipoElectronico->load('equipoElectronico'));
    }

    public function update(UpdateFallaEquipoElectronicoRequest $request, FallaEquipoElectronico $fallaEquipoElectronico)
    {
        $fallaEquipoElectronico->update($request->validated());

        return response()->json($fallaEquipoElectronico->load('equipoElectronico'));
    }

    public function destroy(FallaEquipoElectronico $fallaEquipoElectronico)
    {
        $fallaEquipoElectronico->delete();

        return response()->noContent();
    }
}
