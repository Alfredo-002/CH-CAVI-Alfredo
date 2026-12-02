<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEquipoElectronicoRequest;
use App\Http\Requests\UpdateEquipoElectronicoRequest;
use App\Models\EquipoElectronico;

class EquipoElectronicoController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(EquipoElectronico::class, 'equipoElectronico');
    }

    public function index()
    {
        return response()->json(EquipoElectronico::query()->with('obra')->get());
    }

    public function store(StoreEquipoElectronicoRequest $request)
    {
        return response()->json(
            EquipoElectronico::create($request->validated())->load('obra'),
            201
        );
    }

    public function show(EquipoElectronico $equipoElectronico)
    {
        return response()->json($equipoElectronico->load('obra'));
    }

    public function update(UpdateEquipoElectronicoRequest $request, EquipoElectronico $equipoElectronico)
    {
        $equipoElectronico->update($request->validated());

        return response()->json($equipoElectronico->load('obra'));
    }

    public function destroy(EquipoElectronico $equipoElectronico)
    {
        $equipoElectronico->delete();

        return response()->noContent();
    }
}
