<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePsicologiaRequest;
use App\Http\Requests\UpdatePsicologiaRequest;
use App\Models\Psicologia;
use Illuminate\Http\Request;

class PsicologiaController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(Psicologia::class, 'psicologia');
    }

    public function index(Request $request)
    {
        return response()->json(
            $this->filterByWorker(Psicologia::query()->with('trabajador'), $request)->get()
        );
    }

    public function store(StorePsicologiaRequest $request)
    {
        return response()->json(
            Psicologia::create($request->validated())->load('trabajador'),
            201
        );
    }

    public function show(Psicologia $psicologia)
    {
        return response()->json($psicologia->load('trabajador'));
    }

    public function update(UpdatePsicologiaRequest $request, Psicologia $psicologia)
    {
        $psicologia->update($request->validated());

        return response()->json($psicologia->load('trabajador'));
    }

    public function destroy(Psicologia $psicologia)
    {
        $psicologia->delete();

        return response()->noContent();
    }
}
