<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePuestoRequest;
use App\Http\Requests\UpdatePuestoRequest;
use App\Models\Puesto;

class PuestoController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(Puesto::class, 'puesto');
    }

    public function index()
    {
        return response()->json(Puesto::query()->get());
    }

    public function store(StorePuestoRequest $request)
    {
        return response()->json(Puesto::create($request->validated()), 201);
    }

    public function show(Puesto $puesto)
    {
        return response()->json($puesto);
    }

    public function update(UpdatePuestoRequest $request, Puesto $puesto)
    {
        $puesto->update($request->validated());

        return response()->json($puesto);
    }

    public function destroy(Puesto $puesto)
    {
        $puesto->delete();

        return response()->noContent();
    }
}
