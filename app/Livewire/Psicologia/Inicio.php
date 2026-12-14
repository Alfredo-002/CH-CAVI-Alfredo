<?php

namespace App\Livewire\Psicologia;

use App\Models\HistorialTrabajador;
use App\Models\Psicologia;
use App\Models\Trabajador;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class Inicio extends Component
{
    use AuthorizesRequests;
    use WithPagination;

    public string $section = 'inicio';

    public string $search = '';

    public int $perPage = 10;

    public ?int $trabajadorSeleccionadoId = null;

    public ?int $evaluacionId = null;

    #[Locked]
    public ?int $returnToExpedienteWorkerId = null;

    public string $inteligencia = '';

    public string $niveles_da = '';

    public string $personalidad = '';

    public string $competencias = '';

    public string $niveles_dan = '';

    public string $comportamiento = '';

    public string $fecha_eval = '';

    public function mount(): void
    {
        abort_unless(auth()->check(), 401);

        abort_unless(
            auth()->user()->gerencia?->nombre === 'Psicología',
            403,
            'No tienes acceso al módulo de Psicología.'
        );

        $this->authorize('viewAny', Psicologia::class);

        $this->fecha_eval = now()->toDateString();

        if (request()->boolean('desde_expediente')) {
            $evaluationId = filter_var(request()->query('editar_evaluacion'), FILTER_VALIDATE_INT);
            $workerId = filter_var(request()->query('trabajador'), FILTER_VALIDATE_INT);
            $evaluation = Psicologia::query()->findOrFail($evaluationId ?: 0);
            abort_unless($workerId && $evaluation->trabajador_id === $workerId, 404);

            $this->openEvaluations($workerId);
            $this->editEvaluacion($evaluation->id);
            $this->returnToExpedienteWorkerId = $workerId;
        }
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function openSection(string $section): void
    {
        $allowed = [
            'inicio',
            'expedientes',
            'evaluacion-trabajador',
            'reportes',
        ];

        abort_unless(in_array($section, $allowed, true), 404);

        match ($section) {
            'expedientes',
            'evaluacion-trabajador',
            'reportes' => $this->authorize(
                'viewAny',
                Psicologia::class
            ),

            default => null,
        };

        $this->section = $section;

        if ($section === 'inicio') {
            $this->trabajadorSeleccionadoId = null;
            $this->resetFormulario();
        }

        if ($section === 'expedientes') {
            $this->trabajadorSeleccionadoId = null;
            $this->resetFormulario();
        }

        $this->resetPage();
        $this->resetPage('evaluacionesPage');
        $this->resetValidation();
    }

    public function openEvaluations(int $trabajadorId): void
    {
        $this->authorize('viewAny', Psicologia::class);

        $trabajador = Trabajador::query()->findOrFail($trabajadorId);

        $this->authorize('view', $trabajador);
        $trabajador->load('evaluacionesPsicologicas');

        $this->trabajadorSeleccionadoId = $trabajador->id;
        $this->section = 'evaluacion-trabajador';

        $this->resetFormulario();
        $this->resetPage('evaluacionesPage');
        $this->resetValidation();
    }

    protected function evaluacionRules(): array
    {
        return [
            'trabajadorSeleccionadoId' => [
                'required',
                'integer',
                Rule::exists('trabajadors', 'id')
                    ->whereNull('deleted_at'),
            ],
            'inteligencia' => [
                'required',
                'string',
                'max:200',
            ],
            'niveles_da' => [
                'required',
                'string',
                'max:200',
            ],
            'personalidad' => [
                'required',
                'string',
                'max:200',
            ],
            'competencias' => [
                'required',
                'string',
                'max:200',
            ],
            'niveles_dan' => [
                'required',
                Rule::in(['si', 'no']),
            ],
            'comportamiento' => [
                'required',
                'string',
                'max:50',
            ],
            'fecha_eval' => [
                'required',
                'date',
            ],
        ];
    }

    public function saveEvaluacion(): void
    {
        $this->authorize('create', Psicologia::class);

        $data = $this->validate($this->evaluacionRules());

        // Verificar que el trabajador esté laboralmente vigente antes de crear la evaluación.
        $estaVigente = HistorialTrabajador::query()
            ->where('trabajador_id', $data['trabajadorSeleccionadoId'])
            ->latestEffective()
            ->vigente()
            ->exists();

        if (! $estaVigente) {
            throw ValidationException::withMessages([
                'trabajadorSeleccionadoId' => 'No se puede registrar una evaluación a un trabajador dado de baja.',
            ]);
        }

        Psicologia::query()->create([
            'trabajador_id' => $data['trabajadorSeleccionadoId'],
            'inteligencia' => $data['inteligencia'],
            'niveles_da' => $data['niveles_da'],
            'personalidad' => $data['personalidad'],
            'competencias' => $data['competencias'],
            'niveles_dan' => $data['niveles_dan'],
            'comportamiento' => $data['comportamiento'],
            'fecha_eval' => $data['fecha_eval'],
        ]);

        $this->resetFormulario();

        session()->flash(
            'success',
            'La evaluación psicológica quedó registrada correctamente.'
        );
    }

    public function editEvaluacion(int $evaluacionId): void
    {
        $evaluacion = Psicologia::query()
            ->findOrFail($evaluacionId);

        $this->authorize('update', $evaluacion);

        abort_unless(
            $evaluacion->trabajador_id === $this->trabajadorSeleccionadoId,
            404
        );

        $this->evaluacionId = $evaluacion->id;
        $this->inteligencia = $evaluacion->inteligencia;
        $this->niveles_da = $evaluacion->niveles_da;
        $this->personalidad = $evaluacion->personalidad;
        $this->competencias = $evaluacion->competencias;
        $this->niveles_dan = $evaluacion->niveles_dan;
        $this->comportamiento = $evaluacion->comportamiento;
        $this->fecha_eval = $evaluacion->fecha_eval->format('Y-m-d');

        $this->resetValidation();
    }

    public function updateEvaluacion(): void
    {
        $evaluacion = Psicologia::query()
            ->findOrFail($this->evaluacionId);

        $this->authorize('update', $evaluacion);

        abort_unless(
            $evaluacion->trabajador_id === $this->trabajadorSeleccionadoId,
            404
        );

        $data = $this->validate($this->evaluacionRules());

        $evaluacion->update([
            'inteligencia' => $data['inteligencia'],
            'niveles_da' => $data['niveles_da'],
            'personalidad' => $data['personalidad'],
            'competencias' => $data['competencias'],
            'niveles_dan' => $data['niveles_dan'],
            'comportamiento' => $data['comportamiento'],
            'fecha_eval' => $data['fecha_eval'],
        ]);
        $returnWorkerId = $this->returnToExpedienteWorkerId;

        $this->resetFormulario();

        session()->flash(
            'success',
            'La evaluación psicológica quedó actualizada.'
        );

        if ($returnWorkerId !== null) {
            session()->flash('status', 'La evaluación psicológica quedó actualizada.');
            redirect()->route('trabajadores.expediente', [
                'trabajador' => $returnWorkerId,
                'seccion' => 'evaluaciones-psicologicas',
            ]);
        }
    }

    public function deleteEvaluacion(int $evaluacionId): void
    {
        $evaluacion = Psicologia::query()
            ->findOrFail($evaluacionId);

        $this->authorize('delete', $evaluacion);

        abort_unless(
            $evaluacion->trabajador_id === $this->trabajadorSeleccionadoId,
            404
        );

        $evaluacion->delete();

        if ($this->evaluacionId === $evaluacionId) {
            $this->resetFormulario();
        }

        session()->flash(
            'success',
            'La evaluación psicológica quedó eliminada.'
        );
    }

    public function cancelEvaluacion(): void
    {
        $this->resetFormulario();
    }

    private function resetFormulario(): void
    {
        $this->reset([
            'evaluacionId',
            'inteligencia',
            'niveles_da',
            'personalidad',
            'competencias',
            'niveles_dan',
            'comportamiento',
        ]);

        $this->fecha_eval = now()->toDateString();

        $this->resetValidation();
    }

    public function render()
    {
        $this->authorize('viewAny', Psicologia::class);

        $trabajadores = Trabajador::query()
            ->withCount('evaluacionesPsicologicas')
            ->when(
                filled($this->search),
                function ($query) {
                    $search = '%' . trim($this->search) . '%';

                    $query->where(function ($query) use ($search) {
                        $query
                            ->where('nombre', 'like', $search)
                            ->orWhere('apellido_paterno', 'like', $search)
                            ->orWhere('apellido_materno', 'like', $search)
                            ->orWhere('nt', 'like', $search)
                            ->orWhere('nss', 'like', $search)
                            ->orWhere('curp', 'like', $search)
                            ->orWhere('rfc', 'like', $search);
                    });
                }
            )
            ->orderBy('apellido_paterno')
            ->orderBy('apellido_materno')
            ->orderBy('nombre')
            ->orderBy('id')
            ->paginate($this->perPage);

        $trabajadorSeleccionado = null;

        $evaluaciones = null;
        $canUpdateCurrentEvaluation = false;
        $canViewHistory = auth()->user()->can('viewAny', HistorialTrabajador::class);
        $monthStart = now()->startOfMonth()->toDateString();
        $monthEnd = now()->endOfMonth()->toDateString();

        $workersWithoutEvaluationQuery = Trabajador::query()
            ->whereDoesntHave('evaluacionesPsicologicas');

        if ($canViewHistory) {
            $workersWithoutEvaluationQuery->with([
                'historialLaboral' => fn (Builder $query): Builder => $query
                    ->vigente()
                    ->latestEffective()
                    ->with('puesto'),
            ]);
        }

        $workersWithoutEvaluationCount = (clone $workersWithoutEvaluationQuery)
            ->count();
        $workersWithoutEvaluation = (clone $workersWithoutEvaluationQuery)
            ->orderBy('apellido_paterno')
            ->orderBy('apellido_materno')
            ->orderBy('nombre')
            ->orderBy('id')
            ->limit(5)
            ->get();

        $recentEvaluations = Psicologia::query()
            ->whereHas('trabajador')
            ->with('trabajador')
            ->orderByDesc('fecha_eval')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        if ($this->trabajadorSeleccionadoId !== null) {
            $trabajadorSeleccionado = Trabajador::query()->findOrFail($this->trabajadorSeleccionadoId);
            $this->authorize('view', $trabajadorSeleccionado);
            $trabajadorSeleccionado->load('evaluacionesPsicologicas');

            $evaluaciones = $trabajadorSeleccionado->evaluacionesPsicologicas()
                ->latest('fecha_eval')
                ->latest('id')
                ->paginate(
                    $this->perPage,
                    ['*'],
                    'evaluacionesPage'
                );

            if ($this->evaluacionId !== null) {
                $currentEvaluation = Psicologia::query()
                    ->where('trabajador_id', $trabajadorSeleccionado->id)
                    ->find($this->evaluacionId);

                $canUpdateCurrentEvaluation = $currentEvaluation !== null
                    && auth()->user()->can('update', $currentEvaluation);
            }
        }

        $altasRecientes = $canViewHistory ? HistorialTrabajador::query()
            ->with([
                'trabajador',
                'obra',
                'puesto',
                'departamento',
            ])
            ->orderByDesc('fecha_inicio')
            ->orderByDesc('id')
            ->limit(5)
            ->get() : collect();

        $bajasRecientes = $canViewHistory ? HistorialTrabajador::query()
            ->with([
                'trabajador',
                'obra',
                'puesto',
                'departamento',
            ])
            ->where(function (Builder $query): void {
                $query->vencido()
                    ->orWhere(fn (Builder $query): Builder => $query->inactivo());
            })
            ->orderByDesc('fecha_fin')
            ->orderByDesc('id')
            ->limit(5)
            ->get() : collect();

        return view('livewire.psicologia.inicio', [
            'trabajadores' => $trabajadores,
            'trabajadoresRegistrados' => Trabajador::query()->count(),
            'evaluacionesRealizadas' => Psicologia::query()->count(),
            'evaluacionesDelMes' => Psicologia::query()
                ->whereBetween('fecha_eval', [$monthStart, $monthEnd])
                ->count(),
            'trabajadoresSinEvaluacion' => $workersWithoutEvaluationCount,
            'trabajadoresPendientes' => $workersWithoutEvaluation,
            'evaluacionesRecientes' => $recentEvaluations,
            'trabajadorSeleccionado' => $trabajadorSeleccionado,
            'evaluaciones' => $evaluaciones,
            'canUpdateCurrentEvaluation' => $canUpdateCurrentEvaluation,
            'altasRecientes' => $altasRecientes,
            'bajasRecientes' => $bajasRecientes,
            'canViewHistory' => $canViewHistory,
        ])->layout('layouts.app', [
            'title' => 'Gerencia de Psicología',
        ]);
    }
}