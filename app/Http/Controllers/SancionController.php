<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSancionRequest;
use App\Http\Requests\UpdateSancionRequest;
use App\Models\Sancion;
use App\Models\Trabajador;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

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
        $data = $request->validated();
        $worker = Trabajador::query()->findOrFail($data['trabajador_id']);
        $this->authorize('view', $worker);

        if (isset($data['adjunto'])) {
            $path = $data['adjunto']->store('sanciones/adjuntos', 'public');
            abort_unless(is_string($path), 500, 'No se pudo almacenar el documento adjunto.');
            $data['adjunto'] = $path;
        }

        return response()->json(
            $worker->sanciones()->create($data)->load('trabajador'),
            201
        );
    }

    public function show(Sancion $sancion)
    {
        return response()->json($sancion->load('trabajador'));
    }

    public function documento(Sancion $sancion)
    {
        $this->authorize('view', $sancion);
        abort_unless(
            filled($sancion->adjunto)
            && Storage::disk('public')->exists($sancion->adjunto),
            404,
        );

        return Storage::disk('public')->response(
            $sancion->adjunto,
            basename($sancion->adjunto),
            ['Cache-Control' => 'private, no-store'],
            'inline',
        );
    }

    public function update(UpdateSancionRequest $request, Sancion $sancion)
    {
        $data = $request->validated();

        if (array_key_exists('trabajador_id', $data)) {
            $worker = Trabajador::query()->findOrFail($data['trabajador_id']);
            $this->authorize('view', $worker);
        }

        if (isset($data['adjunto'])) {
            $path = $data['adjunto']->store('sanciones/adjuntos', 'public');
            abort_unless(is_string($path), 500, 'No se pudo almacenar el documento adjunto.');
            $data['adjunto'] = $path;
        }

        $sancion->update($data);

        return response()->json($sancion->load('trabajador'));
    }

    public function destroy(Sancion $sancion)
    {
        $sancion->delete();

        return response()->noContent();
    }
}
