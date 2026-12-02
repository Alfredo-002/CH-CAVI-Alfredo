<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDepartamentoRequest;
use App\Http\Requests\UpdateDepartamentoRequest;
use App\Models\Departamento;

class DepartamentoController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(Departamento::class, 'departamento');
    }

    public function index()
    {
        return response()->json(Departamento::query()->get());
    }

    public function store(StoreDepartamentoRequest $request)
    {
        return response()->json(Departamento::create($request->validated()), 201);
    }

    public function show(Departamento $departamento)
    {
        return response()->json($departamento);
    }

    public function update(UpdateDepartamentoRequest $request, Departamento $departamento)
    {
        $departamento->update($request->validated());

        return response()->json($departamento);
    }

    public function destroy(Departamento $departamento)
    {
        $departamento->delete();

        return response()->noContent();
    }
}
