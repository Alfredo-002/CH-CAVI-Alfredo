<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSancionRequest;
use App\Http\Requests\UpdateSancionRequest;
use App\Models\Sancion;
use Illuminate\Http\Request;

class SancionController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(Sancion::class, 'sancion');
    }

    public function index(Request $request)
    {
        return response()->json(
            $this->filterByWorker(Sancion::query()->with('trabajador'), $request)->get()
        );
    }

    public function store(StoreSancionRequest $request)
    {
        return response()->json(
            Sancion::create($request->validated())->load('trabajador'),
            201
        );
    }

    public function show(Sancion $sancion)
    {
        return response()->json($sancion->load('trabajador'));
    }

    public function update(UpdateSancionRequest $request, Sancion $sancion)
    {
        $sancion->update($request->validated());

        return response()->json($sancion->load('trabajador'));
    }

    public function destroy(Sancion $sancion)
    {
        $sancion->delete();

        return response()->noContent();
    }
}
