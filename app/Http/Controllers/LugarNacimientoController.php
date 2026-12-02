<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLugarNacimientoRequest;
use App\Http\Requests\UpdateLugarNacimientoRequest;
use App\Models\LugarNacimiento;

class LugarNacimientoController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(LugarNacimiento::class, 'lugarNacimiento');
    }

    public function index()
    {
        return response()->json(LugarNacimiento::query()->get());
    }

    public function store(StoreLugarNacimientoRequest $request)
    {
        return response()->json(
            LugarNacimiento::create($request->validated()),
            201
        );
    }

    public function show(LugarNacimiento $lugarNacimiento)
    {
        return response()->json($lugarNacimiento);
    }

    public function update(UpdateLugarNacimientoRequest $request, LugarNacimiento $lugarNacimiento)
    {
        $lugarNacimiento->update($request->validated());

        return response()->json($lugarNacimiento);
    }

    public function destroy(LugarNacimiento $lugarNacimiento)
    {
        $lugarNacimiento->delete();

        return response()->noContent();
    }
}
