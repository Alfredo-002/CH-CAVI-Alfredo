<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTipoSangreRequest;
use App\Http\Requests\UpdateTipoSangreRequest;
use App\Models\TipoSangre;

class TipoSangreController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(TipoSangre::class, 'tipoSangre');
    }

    public function index()
    {
        return response()->json(TipoSangre::query()->get());
    }

    public function store(StoreTipoSangreRequest $request)
    {
        return response()->json(
            TipoSangre::create($request->validated()),
            201
        );
    }

    public function show(TipoSangre $tipoSangre)
    {
        return response()->json($tipoSangre);
    }

    public function update(UpdateTipoSangreRequest $request, TipoSangre $tipoSangre)
    {
        $tipoSangre->update($request->validated());

        return response()->json($tipoSangre);
    }

    public function destroy(TipoSangre $tipoSangre)
    {
        $tipoSangre->delete();

        return response()->noContent();
    }
}
