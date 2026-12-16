<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCursoRequest;
use App\Http\Requests\UpdateCursoRequest;
use App\Models\Curso;
use App\Models\CursoCatalogo;
use App\Models\Trabajador;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CursoController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(Curso::class, 'curso');
    }

    public function index(Request $request)
    {
        return response()->json(
            $this->filterByWorker(Curso::query()->with(['trabajador', 'catalogo']), $request)->get()
        );
    }

    public function store(StoreCursoRequest $request)
    {
        $worker = Trabajador::query()->findOrFail($request->validated('trabajador_id'));
        $this->authorize('view', $worker);
        $catalog = CursoCatalogo::query()->findOrFail($request->validated('curso_catalogo_id'));
        $this->authorize('view', $catalog);

        return response()->json(
            Curso::create([
                'trabajador_id' => $worker->id,
                ...$this->catalogSnapshot($catalog),
            ])->load(['trabajador', 'catalogo']),
            201
        );
    }

    public function show(Curso $curso)
    {
        return response()->json($curso->load(['trabajador', 'catalogo']));
    }

    public function constancia(Curso $curso)
    {
        $this->authorize('view', $curso);
        abort_unless(
            filled($curso->constancia_path)
            && Storage::disk('public')->exists($curso->constancia_path),
            404,
        );

        return Storage::disk('public')->response(
            $curso->constancia_path,
            basename($curso->constancia_path),
            ['Cache-Control' => 'private, no-store'],
            'inline',
        );
    }

    public function update(UpdateCursoRequest $request, Curso $curso)
    {
        $data = $request->validated();

        if (array_key_exists('trabajador_id', $data)) {
            $worker = Trabajador::query()->findOrFail($data['trabajador_id']);
            $this->authorize('view', $worker);
            $curso->trabajador()->associate($worker);
        }

        if (array_key_exists('curso_catalogo_id', $data)) {
            $catalog = CursoCatalogo::query()->findOrFail($data['curso_catalogo_id']);
            $this->authorize('view', $catalog);
            $curso->fill($this->catalogSnapshot($catalog));
        }

        $curso->save();

        return response()->json($curso->load(['trabajador', 'catalogo']));
    }

    public function destroy(Curso $curso)
    {
        $curso->delete();

        return response()->noContent();
    }

    private function catalogSnapshot(CursoCatalogo $catalog): array
    {
        return [
            'curso_catalogo_id' => $catalog->id,
            'seccion' => $catalog->seccion,
            'tema' => $catalog->tema,
            'tipo' => $catalog->tipo,
            'instructor' => $catalog->instructor,
        ];
    }
}
