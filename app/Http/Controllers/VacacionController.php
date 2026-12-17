<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreVacacionRequest;
use App\Http\Requests\UpdateVacacionRequest;
use App\Models\Trabajador;
use App\Models\Vacacion;
use App\Services\VacacionScheduleService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VacacionController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(Vacacion::class, 'vacacion');
    }

    public function index(Request $request)
    {
        return response()->json(
            $this->filterByWorker(Vacacion::query()->with(['trabajador', 'periodos', 'diasCuenta']), $request)->get()
        );
    }

    public function store(StoreVacacionRequest $request)
    {
        $validated = $request->validated();

        return response()->json(
            DB::transaction(function () use ($validated): Vacacion {
                $workerId = (int) $validated['trabajador_id'];
                Trabajador::query()->whereKey($workerId)->lockForUpdate()->firstOrFail();
                if (isset($validated['dias_autorizados'])) {
                    app(VacacionScheduleService::class)->assertWithinAllowance([
                        1 => [
                            'fecha_inicio' => $validated['fecha_inicio'],
                            'fecha_fin' => $validated['fecha_fin'],
                        ],
                    ], [], (int) $validated['dias_autorizados']);
                }
                app(VacacionScheduleService::class)->assertNoOverlap($workerId, [
                    1 => [
                        'fecha_inicio' => $validated['fecha_inicio'],
                        'fecha_fin' => $validated['fecha_fin'],
                    ],
                ]);

                return Vacacion::crearConFolio($validated)->load(['trabajador', 'periodos', 'diasCuenta']);
            }),
            201
        );
    }

    public function show(Vacacion $vacacion)
    {
        return response()->json($vacacion->load(['trabajador', 'periodos', 'diasCuenta']));
    }

    public function update(UpdateVacacionRequest $request, Vacacion $vacacion)
    {
        $validated = $request->validated();
        $scheduleChanged = array_intersect(
            array_keys($validated),
            ['trabajador_id', 'fecha_inicio', 'fecha_fin', 'dias_autorizados'],
        ) !== [];

        DB::transaction(function () use ($validated, $vacacion, $scheduleChanged): void {
            $vacacion->loadMissing(['periodos', 'diasCuenta']);
            $workerId = (int) ($validated['trabajador_id'] ?? $vacacion->trabajador_id);
            if (
                $workerId !== $vacacion->trabajador_id
                && ($vacacion->periodos->isNotEmpty() || $vacacion->diasCuenta->isNotEmpty())
            ) {
                throw ValidationException::withMessages([
                    'trabajador_id' => 'No es posible cambiar el trabajador de una vacación con períodos o días a cuenta registrados.',
                ]);
            }

            if ($scheduleChanged) {
                Trabajador::query()->whereKey($workerId)->lockForUpdate()->firstOrFail();
                $start = $validated['fecha_inicio'] ?? $vacacion->fecha_inicio->toDateString();
                $end = $validated['fecha_fin'] ?? $vacacion->fecha_fin->toDateString();
                $periods = [
                    1 => ['fecha_inicio' => $start, 'fecha_fin' => $end],
                ];

                foreach ($vacacion->periodos as $period) {
                    $periods[$period->numero] = [
                        'fecha_inicio' => $period->fecha_inicio->toDateString(),
                        'fecha_fin' => $period->fecha_fin->toDateString(),
                    ];
                }

                $accountDays = $vacacion->diasCuenta
                    ->mapWithKeys(fn ($day): array => [$day->numero => $day->fecha->toDateString()])
                    ->all();

                $authorizedDays = $validated['dias_autorizados'] ?? $vacacion->dias_autorizados;
                if ($authorizedDays !== null) {
                    app(VacacionScheduleService::class)->assertWithinAllowance(
                        $periods,
                        $accountDays,
                        (int) $authorizedDays,
                    );
                }

                app(VacacionScheduleService::class)->assertNoOverlap(
                    $workerId,
                    $periods,
                    $accountDays,
                    $vacacion->id,
                );
            }

            $vacacion->update($validated);
        });

        return response()->json($vacacion->load(['trabajador', 'periodos', 'diasCuenta']));
    }

    public function destroy(Vacacion $vacacion)
    {
        $vacacion->delete();

        return response()->noContent();
    }
}
