<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreParentescoRequest;
use App\Http\Requests\UpdateParentescoRequest;
use App\Models\Parentesco;

class ParentescoController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(Parentesco::class, 'parentesco');
    }

    public function index()
    {
        return response()->json(Parentesco::query()->get());
    }

    public function store(StoreParentescoRequest $request)
    {
        return response()->json(Parentesco::create($request->validated()), 201);
    }

    public function show(Parentesco $parentesco)
    {
        return response()->json($parentesco);
    }

    public function update(UpdateParentescoRequest $request, Parentesco $parentesco)
    {
        $parentesco->update($request->validated());

        return response()->json($parentesco);
    }

    public function destroy(Parentesco $parentesco)
    {
        $parentesco->delete();

        return response()->noContent();
    }
}
