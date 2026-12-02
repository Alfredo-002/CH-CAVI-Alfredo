<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTipoUsuarioRequest;
use App\Http\Requests\UpdateTipoUsuarioRequest;
use App\Models\TipoUsuarioCh;

class TipoUsuarioController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(TipoUsuarioCh::class, 'tipoUsuario');
    }

    public function index()
    {
        return response()->json(TipoUsuarioCh::query()->get());
    }

    public function store(StoreTipoUsuarioRequest $request)
    {
        return response()->json(TipoUsuarioCh::create($request->validated()), 201);
    }

    public function show(TipoUsuarioCh $tipoUsuario)
    {
        return response()->json($tipoUsuario);
    }

    public function update(UpdateTipoUsuarioRequest $request, TipoUsuarioCh $tipoUsuario)
    {
        $tipoUsuario->update($request->validated());

        return response()->json($tipoUsuario);
    }

    public function destroy(TipoUsuarioCh $tipoUsuario)
    {
        $tipoUsuario->delete();

        return response()->noContent();
    }
}
