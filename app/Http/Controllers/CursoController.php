<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCursoRequest;
use App\Http\Requests\UpdateCursoRequest;
use App\Models\Curso;
use Illuminate\Http\Request;

class CursoController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(Curso::class, 'curso');
    }

    public function index(Request $request)
    {
        return response()->json(
            $this->filterByWorker(Curso::query()->with('trabajador'), $request)->get()
        );
    }

    public function store(StoreCursoRequest $request)
    {
        return response()->json(
            Curso::create($request->validated())->load('trabajador'),
            201
        );
    }

    public function show(Curso $curso)
    {
        return response()->json($curso->load('trabajador'));
    }

    public function update(UpdateCursoRequest $request, Curso $curso)
    {
        $curso->update($request->validated());

        return response()->json($curso->load('trabajador'));
    }

    public function destroy(Curso $curso)
    {
        $curso->delete();

        return response()->noContent();
    }
}
