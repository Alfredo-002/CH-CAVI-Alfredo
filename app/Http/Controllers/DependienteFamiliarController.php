<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDependienteFamiliarRequest;
use App\Http\Requests\UpdateDependienteFamiliarRequest;
use App\Models\DependienteFamiliar;
use Illuminate\Http\Request;

class DependienteFamiliarController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(DependienteFamiliar::class, 'dependienteFamiliar');
    }

    public function index(Request $request)
    {
        return response()->json(
            $this->filterByWorker(
                DependienteFamiliar::query()->with(['trabajador', 'parentesco']),
                $request,
            )->get()
        );
    }

    public function store(StoreDependienteFamiliarRequest $request)
    {
        return response()->json(
            DependienteFamiliar::create($request->validated())->load(['trabajador', 'parentesco']),
            201
        );
    }

    public function show(DependienteFamiliar $dependienteFamiliar)
    {
        return response()->json($dependienteFamiliar->load(['trabajador', 'parentesco']));
    }

    public function update(UpdateDependienteFamiliarRequest $request, DependienteFamiliar $dependienteFamiliar)
    {
        $dependienteFamiliar->update($request->validated());

        return response()->json($dependienteFamiliar->load(['trabajador', 'parentesco']));
    }

    public function destroy(DependienteFamiliar $dependienteFamiliar)
    {
        $dependienteFamiliar->delete();

        return response()->noContent();
    }
}
