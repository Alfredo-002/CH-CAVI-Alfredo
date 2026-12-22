<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreContratoRequest;
use App\Http\Requests\UpdateContratoRequest;
use App\Models\Contrato;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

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
        $data = $request->validated();
        $document = $data['documento'] ?? null;
        unset($data['documento']);

        if ($document !== null) {
            $path = $document->store('contratos/documentos', 'local');
            abort_unless(is_string($path), 500, 'No se pudo almacenar el contrato adjunto.');
            $data['documento_path'] = $path;
        }

        return response()->json(
            Contrato::create($data)->load('trabajador'),
            201
        );
    }

    public function show(Contrato $contrato)
    {
        return response()->json($contrato->load('trabajador'));
    }

    public function documento(Contrato $contrato)
    {
        $this->authorize('view', $contrato);
        $trabajador = $contrato->trabajador;
        abort_unless($trabajador !== null, 404);
        $this->authorize('view', $trabajador);

        $disk = Storage::disk('local');
        abort_unless(
            filled($contrato->documento_path) && $disk->exists($contrato->documento_path),
            404,
        );

        $filename = $this->contractPdfFilename($contrato, $trabajador->nt);
        $headers = ['Cache-Control' => 'private, no-store'];
        $mimeType = $disk->mimeType($contrato->documento_path);

        if ($mimeType === 'application/pdf') {
            return $disk->download($contrato->documento_path, $filename, $headers);
        }

        abort_unless(in_array($mimeType, ['image/jpeg', 'image/png'], true), 415);

        $imagePath = $disk->path($contrato->documento_path);
        $imageSize = @getimagesize($imagePath);
        abort_unless(
            $imageSize !== false && in_array($imageSize[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true),
            415,
        );

        $options = new Options();
        $options->setChroot(base_path());
        $dompdf = new Dompdf($options);
        $dompdf->setPaper('A4', $imageSize[0] > $imageSize[1] ? 'landscape' : 'portrait');
        $dompdf->loadHtml('<!doctype html><html><head><meta charset="UTF-8"></head><body></body></html>');
        $dompdf->render();

        $canvas = $dompdf->getCanvas();
        $scale = min($canvas->get_width() / $imageSize[0], $canvas->get_height() / $imageSize[1]);
        $width = $imageSize[0] * $scale;
        $height = $imageSize[1] * $scale;
        $canvas->image(
            $imagePath,
            ($canvas->get_width() - $width) / 2,
            ($canvas->get_height() - $height) / 2,
            $width,
            $height,
        );

        $pdf = $dompdf->output();

        return response()->streamDownload(
            static function () use ($pdf): void {
                echo $pdf;
            },
            $filename,
            ['Cache-Control' => 'private, no-store', 'Content-Type' => 'application/pdf'],
        );
    }

    private function contractPdfFilename(Contrato $contrato, string $workerNumber): string
    {
        $workerNumber = Str::slug($workerNumber, '_') ?: 'sin_nt';
        $type = Str::slug($contrato->tipo, '_') ?: 'sin_tipo';
        $date = $contrato->fecha_registro?->format('Ymd') ?? 'sin_fecha';

        return "contrato_{$workerNumber}_{$type}_{$date}.pdf";
    }

    public function update(UpdateContratoRequest $request, Contrato $contrato)
    {
        $data = $request->validated();
        $document = $data['documento'] ?? null;
        unset($data['documento']);
        $oldDocumentPath = $contrato->documento_path;

        if ($document !== null) {
            $path = $document->store('contratos/documentos', 'local');
            abort_unless(is_string($path), 500, 'No se pudo almacenar el contrato adjunto.');
            $data['documento_path'] = $path;
        }

        $contrato->update($data);

        if ($document !== null && filled($oldDocumentPath)) {
            Storage::disk('local')->delete($oldDocumentPath);
        }

        return response()->json($contrato->load('trabajador'));
    }

    public function destroy(Contrato $contrato)
    {
        abort(405, 'Los contratos históricos no pueden eliminarse.');
    }
}
