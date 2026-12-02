<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreClinicoRequest;
use App\Http\Requests\UpdateClinicoRequest;
use App\Models\Clinico;
use Illuminate\Http\Request;

class ClinicoController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(Clinico::class, 'clinico');
    }

    public function index(Request $request)
    {
        return response()->json(
            $this->filterByWorker(Clinico::query()->with('trabajador'), $request)->get()
        );
    }

    public function store(StoreClinicoRequest $request)
    {
        return response()->json(
            Clinico::create($request->validated())->load('trabajador'),
            201
        );
    }

    public function show(Clinico $clinico)
    {
        return response()->json($clinico->load('trabajador'));
    }

    public function update(UpdateClinicoRequest $request, Clinico $clinico)
    {
        $clinico->update($request->validated());

        return response()->json($clinico->load('trabajador'));
    }

    public function destroy(Clinico $clinico)
    {
        $clinico->delete();

        return response()->noContent();
    }
}
