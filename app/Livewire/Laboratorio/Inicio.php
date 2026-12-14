<?php

namespace App\Livewire\Laboratorio;

use App\Models\Clinico;
use App\Models\HistorialTrabajador;
use App\Models\Incapacidad;
use App\Models\TipoSangre;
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
    public ?int $editingEvaluationId = null;
    public bool $showEvaluationForm = false;

    #[Locked]
    public ?int $returnToExpedienteWorkerId = null;

    public array $evaluationForm = [
        'trabajador_id' => '',
        'tipo_examen' => '',
        'fecha_evaluacion' => '',
        'peso' => '',
        'talla' => '',
        'imc' => '',
        'tas' => '',
        'tad' => '',
        'glucosa' => '',
        'colesterol' => '',
        'trigliceridos' => '',
        'urea' => '',
        'hemoglobina' => '',
        'usa_lentes' => false,
        'disminucion_visual' => false,
        'alergias' => false,
        'tipo_alergias' => '',
        'caso_especial' => '',
        'descripcion_caso' => false,
        'apto_ta' => false,
        'apto_er' => false,
        'apto_ec' => false,
        'apto_cm' => false,
        'apto_v' => false,
        'apto_cs' => false,
        'radiografia' => '',
        'descripcion' => '',
    ];

    public function mount(): void
    {
        $this->authorizeGerencia();

        if (request()->boolean('desde_expediente')) {
            $evaluationId = filter_var(request()->query('editar_evaluacion'), FILTER_VALIDATE_INT);
            $workerId = filter_var(request()->query('trabajador'), FILTER_VALIDATE_INT);
            $evaluation = Clinico::query()->findOrFail($evaluationId ?: 0);
            abort_unless($workerId && $evaluation->trabajador_id === $workerId, 404);

            $this->returnToExpedienteWorkerId = $workerId;
            $this->editEvaluation($evaluation->id);
        }
    }

    public function updatingSearch(): void
    {
        $this->resetListPages();
    }

    public function updatingPerPage(): void
    {
        $this->resetListPages();
    }

    public function openSection(string $section): void
    {
        abort_unless(in_array($section, ['inicio', 'expedientes', 'evaluaciones', 'reportes'], true), 404);

        $this->authorizeSection($section);
        $this->section = $section;
        $this->showEvaluationForm = false;
        $this->editingEvaluationId = null;
        $this->resetListPages();
    }

    public function createEvaluation(): void
    {
        $this->authorize('create', Clinico::class);
        $this->authorize('viewAny', Trabajador::class);

        $this->section = 'evaluaciones';
        $this->editingEvaluationId = null;
        $this->showEvaluationForm = true;
        $this->evaluationForm = $this->emptyEvaluationForm();
        $this->resetValidation();
    }

    public function editEvaluation(int $evaluationId): void
    {
        $evaluation = Clinico::query()->findOrFail($evaluationId);
        $this->authorize('view', $evaluation);
        $this->authorize('update', $evaluation);
        $this->authorize('viewAny', Trabajador::class);

        $this->section = 'evaluaciones';
        $this->editingEvaluationId = $evaluation->id;
        $this->showEvaluationForm = true;
        $this->evaluationForm = array_merge(
            $this->emptyEvaluationForm(),
            $evaluation->only(array_keys($this->emptyEvaluationForm())),
        );
        $this->evaluationForm['trabajador_id'] = (string) $evaluation->trabajador_id;
        $this->evaluationForm['fecha_evaluacion'] = $evaluation->fecha_evaluacion->format('Y-m-d');
        $this->resetValidation();
    }

    public function cancelEvaluationForm(): void
    {
        $this->showEvaluationForm = false;
        $this->editingEvaluationId = null;
        $this->resetValidation();
    }

    public function saveEvaluation(): void
    {
        $this->authorize('viewAny', Trabajador::class);

        if ($this->editingEvaluationId === null) {
            $this->authorize('create', Clinico::class);
            $evaluation = new Clinico;
        } else {
            $evaluation = Clinico::query()->findOrFail($this->editingEvaluationId);
            $this->authorize('view', $evaluation);
            $this->authorize('update', $evaluation);
        }

        $validated = $this->validate([
            'evaluationForm.trabajador_id' => ['required', 'integer', Rule::exists('trabajadors', 'id')],
            'evaluationForm.tipo_examen' => ['required', 'string', 'max:100'],
            'evaluationForm.fecha_evaluacion' => ['required', 'date'],
            'evaluationForm.peso' => ['required', 'numeric', 'between:-999999.99,999999.99'],
            'evaluationForm.talla' => ['required', 'numeric', 'between:-999.99,999.99'],
            'evaluationForm.imc' => ['required', 'numeric', 'between:-999.99,999.99'],
            'evaluationForm.tas' => ['required', 'string', 'max:50'],
            'evaluationForm.tad' => ['required', 'string', 'max:50'],
            'evaluationForm.glucosa' => ['required', 'numeric', 'between:-999999.99,999999.99'],
            'evaluationForm.colesterol' => ['required', 'numeric', 'between:-999999.99,999999.99'],
            'evaluationForm.trigliceridos' => ['required', 'numeric', 'between:-999999.99,999999.99'],
            'evaluationForm.urea' => ['required', 'numeric', 'between:-999999.99,999999.99'],
            'evaluationForm.hemoglobina' => ['required', 'numeric', 'between:-999999.99,999999.99'],
            'evaluationForm.usa_lentes' => ['required', 'boolean'],
            'evaluationForm.disminucion_visual' => ['required', 'boolean'],
            'evaluationForm.alergias' => ['required', 'boolean'],
            'evaluationForm.tipo_alergias' => ['nullable', 'string', 'max:50'],
            'evaluationForm.caso_especial' => ['nullable', 'string', 'max:100'],
            'evaluationForm.descripcion_caso' => ['required', 'boolean'],
            'evaluationForm.apto_ta' => ['required', 'boolean'],
            'evaluationForm.apto_er' => ['required', 'boolean'],
            'evaluationForm.apto_ec' => ['required', 'boolean'],
            'evaluationForm.apto_cm' => ['required', 'boolean'],
            'evaluationForm.apto_v' => ['required', 'boolean'],
            'evaluationForm.apto_cs' => ['required', 'boolean'],
            'evaluationForm.radiografia' => ['nullable', 'string'],
            'evaluationForm.descripcion' => ['nullable', 'string'],
        ])['evaluationForm'];

        if ($this->returnToExpedienteWorkerId !== null) {
            abort_unless((int) $validated['trabajador_id'] === $this->returnToExpedienteWorkerId, 404);
        }

        // Para nuevas evaluaciones, verificar que el trabajador esté laboralmente vigente.
        if ($this->editingEvaluationId === null) {
            $estaVigente = HistorialTrabajador::query()
                ->where('trabajador_id', $validated['trabajador_id'])
                ->latestEffective()
                ->vigente()
                ->exists();

            if (! $estaVigente) {
                throw ValidationException::withMessages([
                    'evaluationForm.trabajador_id' => 'No se puede registrar una evaluación a un trabajador dado de baja.',
                ]);
            }
        }

        $evaluation->fill($validated)->save();
        $this->showEvaluationForm = false;
        $this->editingEvaluationId = null;
        $this->resetListPages();
        session()->flash('status', 'Evaluación clínica guardada correctamente.');

        if ($this->returnToExpedienteWorkerId !== null) {
            redirect()->route('trabajadores.expediente', [
                'trabajador' => $this->returnToExpedienteWorkerId,
                'seccion' => 'evaluaciones-clinicas',
            ]);
        }
    }

    public function render()
    {
        $this->authorizeGerencia();
        $this->authorizeSection($this->section);

        $user = auth()->user();
        $canViewWorkers = $user->can('viewAny', Trabajador::class);
        $canViewEvaluations = $user->can('viewAny', Clinico::class);
        $canViewIncapacities = $user->can('viewAny', Incapacidad::class);
        $perPage = in_array($this->perPage, [10, 25, 50, 100], true) ? $this->perPage : 10;

        $workers = $this->section === 'expedientes' && $canViewWorkers
            ? $this->searchWorkers(Trabajador::query()->with('tipoSangre'))
                ->when($canViewEvaluations, fn (Builder $query): Builder => $query->withCount('evaluacionesClinicas'))
                ->orderBy('apellido_paterno')
                ->orderBy('nombre')
                ->orderBy('id')
                ->paginate($perPage, ['*'], 'workersPage')
            : null;

        $evaluations = $this->section === 'evaluaciones' && $canViewEvaluations
            ? $this->searchEvaluations(Clinico::query()->with('trabajador'))
                ->orderByDesc('fecha_evaluacion')
                ->orderByDesc('id')
                ->paginate($perPage, ['*'], 'evaluationsPage')
            : null;

        return view('livewire.laboratorio.inicio', [
            'workers' => $workers,
            'evaluations' => $evaluations,
            'evaluationWorkers' => $this->showEvaluationForm && $canViewWorkers
                ? Trabajador::query()
                    ->select(['id', 'nt', 'nombre', 'apellido_paterno', 'apellido_materno'])
                    ->whereIn('id', $this->eligibleWorkerIdsQuery())
                    ->orderBy('apellido_paterno')
                    ->orderBy('nombre')
                    ->get()
                : collect(),
            'recentEvaluations' => $canViewEvaluations
                ? Clinico::query()->with('trabajador')->orderByDesc('fecha_evaluacion')->orderByDesc('id')->limit(5)->get()
                : collect(),
            'workerCount' => $canViewWorkers ? Trabajador::query()->count() : null,
            'evaluationCount' => $canViewEvaluations ? Clinico::query()->count() : null,
            'currentIncapacityCount' => $canViewIncapacities
                ? Incapacidad::query()
                    ->whereDate('fecha_inicio', '<=', today())
                    ->whereDate('fecha_termino', '>=', today())
                    ->count()
                : null,
            'canViewWorkers' => $canViewWorkers,
            'canViewEvaluations' => $canViewEvaluations,
            'canCreateEvaluations' => $user->can('create', Clinico::class) && $canViewWorkers,
            'perPage' => $perPage,
            'textFields' => [
                'tipo_examen' => 'Tipo de examen',
                'tas' => 'TAS',
                'tad' => 'TAD',
                'tipo_alergias' => 'Tipo de alergias',
                'caso_especial' => 'Caso especial',
            ],
            'numericFields' => [
                'peso' => 'Peso',
                'talla' => 'Talla',
                'imc' => 'IMC',
                'glucosa' => 'Glucosa',
                'colesterol' => 'Colesterol',
                'trigliceridos' => 'Triglicéridos',
                'urea' => 'Urea',
                'hemoglobina' => 'Hemoglobina',
            ],
            'booleanFields' => [
                'usa_lentes' => 'Usa lentes',
                'disminucion_visual' => 'Disminución visual',
                'alergias' => 'Alergias',
                'descripcion_caso' => 'Descripción del caso (indicador)',
                'apto_ta' => 'Apto TA',
                'apto_er' => 'Apto ER',
                'apto_ec' => 'Apto EC',
                'apto_cm' => 'Apto CM',
                'apto_v' => 'Apto V',
                'apto_cs' => 'Apto CS',
            ],
        ])->layout('layouts.app', [
            'title' => 'Laboratorio | Capital Humano',
        ]);
    }

    private function searchWorkers(Builder $query): Builder
    {
        if (trim($this->search) === '') {
            return $query;
        }

        $term = '%'.trim($this->search).'%';

        return $query->where(function (Builder $searchQuery) use ($term): void {
            $searchQuery->where('nombre', 'like', $term)
                ->orWhere('apellido_paterno', 'like', $term)
                ->orWhere('apellido_materno', 'like', $term)
                ->orWhere('nt', 'like', $term)
                ->orWhere('nss', 'like', $term)
                ->orWhere('curp', 'like', $term);
        });
    }

    private function searchEvaluations(Builder $query): Builder
    {
        if (trim($this->search) === '') {
            return $query;
        }

        $term = '%'.trim($this->search).'%';

        return $query->where(function (Builder $searchQuery) use ($term): void {
            $searchQuery->where('tipo_examen', 'like', $term)
                ->orWhereHas('trabajador', function (Builder $workerQuery) use ($term): void {
                    $workerQuery->where('nombre', 'like', $term)
                        ->orWhere('apellido_paterno', 'like', $term)
                        ->orWhere('apellido_materno', 'like', $term)
                        ->orWhere('nt', 'like', $term)
                        ->orWhere('nss', 'like', $term)
                        ->orWhere('curp', 'like', $term);
                });
        });
    }

    private function authorizeSection(string $section): void
    {
        match ($section) {
            'expedientes' => $this->authorize('viewAny', Trabajador::class),
            'evaluaciones', 'reportes' => $this->authorize('viewAny', Clinico::class),
            default => null,
        };
    }

    private function authorizeGerencia(): void
    {
        abort_unless(auth()->check(), 401);
        abort_unless(
            auth()->user()->gerencia?->nombre === 'Laboratorio',
            403,
            'No tienes acceso al módulo de Laboratorio.',
        );
    }

    private function resetListPages(): void
    {
        $this->resetPage('workersPage');
        $this->resetPage('evaluationsPage');
    }

    /**
     * Devuelve los IDs de trabajadores con historial laboral vigente
     * según el movimiento más reciente (latestEffective + vigente).
     */
    private function eligibleWorkerIdsQuery(): Builder
    {
        $today = today()->toDateString();

        return HistorialTrabajador::query()
            ->select('trabajador_id')
            ->whereDate('fecha_inicio', '<=', $today)
            ->whereNotExists(function (QueryBuilder $newer) use ($today): void {
                $newer->selectRaw('1')
                    ->from('historial_trabajadores as newer')
                    ->whereColumn('newer.trabajador_id', 'historial_trabajadores.trabajador_id')
                    ->whereNull('newer.deleted_at')
                    ->whereDate('newer.fecha_inicio', '<=', $today)
                    ->where(function (QueryBuilder $dateComparison): void {
                        $dateComparison->whereColumn(
                            'newer.fecha_inicio',
                            '>',
                            'historial_trabajadores.fecha_inicio',
                        )->orWhere(function (QueryBuilder $sameDate): void {
                            $sameDate->whereColumn(
                                'newer.fecha_inicio',
                                '=',
                                'historial_trabajadores.fecha_inicio',
                            )->whereColumn(
                                'newer.id',
                                '>',
                                'historial_trabajadores.id',
                            );
                        });
                    });
            })
            ->vigente();
    }

    private function emptyEvaluationForm(): array
    {
        return [
            'trabajador_id' => '',
            'tipo_examen' => '',
            'fecha_evaluacion' => '',
            'peso' => '',
            'talla' => '',
            'imc' => '',
            'tas' => '',
            'tad' => '',
            'glucosa' => '',
            'colesterol' => '',
            'trigliceridos' => '',
            'urea' => '',
            'hemoglobina' => '',
            'usa_lentes' => false,
            'disminucion_visual' => false,
            'alergias' => false,
            'tipo_alergias' => '',
            'caso_especial' => '',
            'descripcion_caso' => false,
            'apto_ta' => false,
            'apto_er' => false,
            'apto_ec' => false,
            'apto_cm' => false,
            'apto_v' => false,
            'apto_cs' => false,
            'radiografia' => '',
            'descripcion' => '',
        ];
    }
}
