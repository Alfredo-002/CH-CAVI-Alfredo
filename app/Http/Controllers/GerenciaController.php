<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreGerenciaRequest;
use App\Http\Requests\UpdateGerenciaRequest;
use App\Models\Gerencia;

class GerenciaController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(Gerencia::class, 'gerencia');
    }

    public function index()
    {
        return response()->json(Gerencia::query()->get());
    }

    public function store(StoreGerenciaRequest $request)
    {
        return response()->json(Gerencia::create($request->validated()), 201);
    }

    public function show(Gerencia $gerencia)
    {
        return response()->json($gerencia);
    }

    public function update(UpdateGerenciaRequest $request, Gerencia $gerencia)
    {
        $gerencia->update($request->validated());

        return response()->json($gerencia);
    }

    public function destroy(Gerencia $gerencia)
    {
        $gerencia->delete();

        return response()->noContent();
    }
}
