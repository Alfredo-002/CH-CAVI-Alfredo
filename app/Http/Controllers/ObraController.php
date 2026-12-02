<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreObraRequest;
use App\Http\Requests\UpdateObraRequest;
use App\Models\Obra;

class ObraController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(Obra::class, 'obra');
    }

    public function index()
    {
        return response()->json(Obra::query()->get());
    }

    public function store(StoreObraRequest $request)
    {
        return response()->json(Obra::create($request->validated()), 201);
    }

    public function show(Obra $obra)
    {
        return response()->json($obra);
    }

    public function update(UpdateObraRequest $request, Obra $obra)
    {
        $obra->update($request->validated());

        return response()->json($obra);
    }

    public function destroy(Obra $obra)
    {
        $obra->delete();

        return response()->noContent();
    }
}
