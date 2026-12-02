<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEstadoCivilRequest;
use App\Http\Requests\UpdateEstadoCivilRequest;
use App\Models\EstadoCivil;

class EstadoCivilController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(EstadoCivil::class, 'estadoCivil');
    }

    public function index()
    {
        return response()->json(EstadoCivil::query()->get());
    }

    public function store(StoreEstadoCivilRequest $request)
    {
        return response()->json(EstadoCivil::create($request->validated()), 201);
    }

    public function show(EstadoCivil $estadoCivil)
    {
        return response()->json($estadoCivil);
    }

    public function update(UpdateEstadoCivilRequest $request, EstadoCivil $estadoCivil)
    {
        $estadoCivil->update($request->validated());

        return response()->json($estadoCivil);
    }

    public function destroy(EstadoCivil $estadoCivil)
    {
        $estadoCivil->delete();

        return response()->noContent();
    }
}
