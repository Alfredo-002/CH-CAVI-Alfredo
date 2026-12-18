<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreContratoRequest;
use App\Http\Requests\UpdateContratoRequest;
use App\Models\Contrato;
use Illuminate\Http\Request;

class ContratoController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(Contrato::class, 'contrato');
    }

    public function index(Request $request)
    {
        return response()->json(
            $this->filterByWorker(Contrato::query()->with('trabajador'), $request)->get()
        );
    }

    public function store(StoreContratoRequest $request)
    {
        return response()->json(
            Contrato::create($request->validated())->load('trabajador'),
            201
        );
    }

    public function show(Contrato $contrato)
    {
        return response()->json($contrato->load('trabajador'));
    }

    public function update(UpdateContratoRequest $request, Contrato $contrato)
    {
        $contrato->update($request->validated());

        return response()->json($contrato->load('trabajador'));
    }

    public function destroy(Contrato $contrato)
    {
        abort(405, 'Los contratos históricos no pueden eliminarse.');
    }
}
