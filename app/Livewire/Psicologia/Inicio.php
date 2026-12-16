<?php

namespace App\Livewire\Psicologia;

use App\Models\HistorialTrabajador;
use App\Models\Curso;
use App\Models\CursoCatalogo;
use App\Models\Psicologia;
use App\Models\Sancion;
use App\Models\Trabajador;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class Inicio extends Component
{
    use AuthorizesRequests;
    use WithFileUploads;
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

    public string $cursoSearch = '';

    public string $catalogoCursoSearch = '';

    public bool $catalogoCursoFormOpen = false;

    public ?int $catalogoCursoId = null;

    public string $catalogoCursoSeccion = '';

    public string $catalogoCursoTipo = '';

    public string $catalogoCursoInstructor = '';

    public string $catalogoCursoTema = '';

    public string $sancionSearch = '';

    public bool $sancionFormOpen = false;

    public ?int $sancionTrabajadorId = null;

    public string $sancionFecha = '';

    public string $sancionTipo = '';

    public string $sancionMotivo = '';

    public $sancionAdjunto = null;

    public bool $cursoFormOpen = false;

    public ?int $cursoId = null;

    public ?int $cursoTrabajadorId = null;

    public ?int $cursoCatalogoId = null;

    public $cursoConstancia = null;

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
        if ($section === 'cursos') {
            $section = 'cursos-realizados';
        }

        $allowed = [
            'inicio',
            'expedientes',
            'evaluacion-trabajador',
            'reportes',
            'catalogo-cursos',
            'cursos-realizados',
            'sanciones',
        ];

        abort_unless(in_array($section, $allowed, true), 404);

        match ($section) {
            'expedientes',
            'evaluacion-trabajador',
            'reportes' => $this->authorize(
                'viewAny',
                Psicologia::class
            ),
            'catalogo-cursos' => $this->authorize('viewAny', CursoCatalogo::class),
            'cursos-realizados' => $this->authorize('viewAny', Curso::class),
            'sanciones' => $this->authorize('viewAny', Sancion::class),

            default => null,
        };

        if ($section !== 'cursos-realizados' && $this->cursoFormOpen) {
            $this->resetCursoForm();
        }
        if ($section !== 'catalogo-cursos' && $this->catalogoCursoFormOpen) {
            $this->resetCatalogoCursoForm();
        }
        if ($section !== 'sanciones' && $this->sancionFormOpen) {
            $this->resetSancionForm();
        }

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

    public function updatingCursoSearch(): void
    {
        $this->resetPage('cursosPage');
    }

    public function updatingCatalogoCursoSearch(): void
    {
        $this->resetPage('catalogoCursosPage');
    }

    public function updatingSancionSearch(): void
    {
        $this->resetPage('sancionesPage');
    }

    public function updatedCatalogoCursoSeccion(string $section): void
    {
        if ($section !== CursoCatalogo::SECCION_CAPACITACION) {
            $this->catalogoCursoTipo = '';
        }
    }

    public function createCatalogoCurso(): void
    {
        $this->authorize('create', CursoCatalogo::class);
        $this->resetCatalogoCursoForm();
        $this->catalogoCursoFormOpen = true;
        $this->section = 'catalogo-cursos';
    }

    public function editCatalogoCurso(int $catalogoCursoId): void
    {
        $catalog = CursoCatalogo::query()->findOrFail($catalogoCursoId);
        $this->authorize('update', $catalog);

        $this->catalogoCursoId = $catalog->id;
        $this->catalogoCursoSeccion = $catalog->seccion;
        $this->catalogoCursoTipo = $catalog->tipo ?? '';
        $this->catalogoCursoInstructor = $catalog->instructor;
        $this->catalogoCursoTema = $catalog->tema;
        $this->catalogoCursoFormOpen = true;
        $this->section = 'catalogo-cursos';
        $this->resetValidation();
    }

    public function cancelCatalogoCursoForm(): void
    {
        $this->authorize('viewAny', CursoCatalogo::class);
        $this->resetCatalogoCursoForm();
    }

    public function saveCatalogoCurso(): void
    {
        abort_unless($this->section === 'catalogo-cursos' && $this->catalogoCursoFormOpen, 404);

        $catalog = $this->catalogoCursoId === null
            ? null
            : CursoCatalogo::query()->findOrFail($this->catalogoCursoId);

        $this->authorize($catalog === null ? 'create' : 'update', $catalog ?? CursoCatalogo::class);

        $isTrainingSection = $this->catalogoCursoSeccion === CursoCatalogo::SECCION_CAPACITACION;
        $rules = [
            'catalogoCursoSeccion' => ['required', 'string', Rule::in(CursoCatalogo::SECCIONES)],
            'catalogoCursoInstructor' => ['required', 'string', 'max:255'],
            'catalogoCursoTema' => ['required', 'string', 'max:5000'],
            'catalogoCursoTipo' => $isTrainingSection
                ? ['required', 'string', Rule::in(CursoCatalogo::TIPOS)]
                : ['nullable', Rule::prohibitedIf(true)],
        ];
        $data = $this->validate($rules);

        $attributes = [
            'seccion' => $data['catalogoCursoSeccion'],
            'tipo' => $isTrainingSection ? $data['catalogoCursoTipo'] : null,
            'instructor' => $data['catalogoCursoInstructor'],
            'tema' => $data['catalogoCursoTema'],
        ];

        if ($catalog === null) {
            CursoCatalogo::query()->create($attributes);
        } else {
            $catalog->update($attributes);
        }

        $this->resetCatalogoCursoForm();
        $this->resetPage('catalogoCursosPage');
        session()->flash('success', $catalog === null
            ? 'El curso quedó registrado en el catálogo.'
            : 'El curso del catálogo quedó actualizado.');
    }

    public function createCurso(): void
    {
        $this->authorize('create', Curso::class);
        $this->resetCursoForm();
        $this->cursoFormOpen = true;
        $this->section = 'cursos-realizados';
    }

    public function editCurso(int $cursoId): void
    {
        $curso = Curso::query()->findOrFail($cursoId);
        $this->authorize('update', $curso);

        $this->cursoId = $curso->id;
        $this->cursoTrabajadorId = $curso->trabajador_id;
        $this->cursoCatalogoId = $curso->curso_catalogo_id;
        $this->cursoConstancia = null;
        $this->cursoFormOpen = true;
        $this->section = 'cursos-realizados';
        $this->resetValidation();
    }

    public function cancelCursoForm(): void
    {
        $this->authorize('viewAny', Curso::class);
        $this->resetCursoForm();
    }

    public function saveCurso(): void
    {
        abort_unless($this->section === 'cursos-realizados' && $this->cursoFormOpen, 404);

        $curso = $this->cursoId === null
            ? null
            : Curso::query()->findOrFail($this->cursoId);

        $this->authorize($curso === null ? 'create' : 'update', $curso ?? Curso::class);

        $data = $this->validate([
            'cursoTrabajadorId' => [
                'required',
                'integer',
                Rule::exists('trabajadors', 'id')->whereNull('deleted_at'),
            ],
            'cursoCatalogoId' => ['required', 'integer', Rule::exists('catalogo_cursos', 'id')],
            'cursoConstancia' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $worker = Trabajador::query()->findOrFail($data['cursoTrabajadorId']);
        $this->authorize('view', $worker);
        $catalog = CursoCatalogo::query()->findOrFail($data['cursoCatalogoId']);
        $this->authorize('view', $catalog);

        $oldConstanciaPath = $curso?->constancia_path;
        $newConstanciaPath = null;
        if ($this->cursoConstancia !== null) {
            $storedPath = $this->cursoConstancia->store('cursos/constancias', 'public');
            abort_unless(is_string($storedPath), 500, 'No se pudo almacenar la constancia.');
            $newConstanciaPath = $storedPath;
        }
        $attributes = [
            'trabajador_id' => $worker->id,
            'curso_catalogo_id' => $catalog->id,
            'seccion' => $catalog->seccion,
            'tipo' => $catalog->tipo,
            'instructor' => $catalog->instructor,
            'tema' => $catalog->tema,
        ];

        if ($newConstanciaPath !== null) {
            $attributes['constancia_path'] = $newConstanciaPath;
        }

        if ($curso === null) {
            $worker->cursos()->create($attributes);
        } else {
            $curso->update($attributes);
        }

        if ($newConstanciaPath !== null && filled($oldConstanciaPath)) {
            Storage::disk('public')->delete($oldConstanciaPath);
        }

        $this->resetCursoForm();
        $this->resetPage('cursosPage');
        session()->flash('success', $curso === null
            ? 'El curso realizado quedó registrado correctamente.'
            : 'El curso realizado quedó actualizado correctamente.');
    }

    private function resetCatalogoCursoForm(): void
    {
        $this->reset([
            'catalogoCursoId',
            'catalogoCursoSeccion',
            'catalogoCursoTipo',
            'catalogoCursoInstructor',
            'catalogoCursoTema',
        ]);
        $this->catalogoCursoFormOpen = false;
        $this->resetValidation();
    }

    private function resetCursoForm(): void
    {
        $this->reset([
            'cursoId',
            'cursoTrabajadorId',
            'cursoCatalogoId',
            'cursoConstancia',
        ]);
        $this->cursoFormOpen = false;
        $this->resetValidation();
    }

    public function createSancion(): void
    {
        $this->authorize('create', Sancion::class);
        $this->resetSancionForm();
        $this->sancionFecha = now()->toDateString();
        $this->sancionFormOpen = true;
        $this->section = 'sanciones';
    }

    public function cancelSancionForm(): void
    {
        $this->authorize('viewAny', Sancion::class);
        $this->resetSancionForm();
    }

    public function saveSancion(): void
    {
        abort_unless($this->section === 'sanciones' && $this->sancionFormOpen, 404);
        $this->authorize('create', Sancion::class);

        $data = $this->validate([
            'sancionTrabajadorId' => [
                'required',
                'integer',
                Rule::exists('trabajadors', 'id')->whereNull('deleted_at'),
            ],
            'sancionFecha' => ['required', 'date'],
            'sancionTipo' => ['required', 'string', Rule::in(Sancion::TIPOS)],
            'sancionMotivo' => ['required', 'string'],
            'sancionAdjunto' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $worker = Trabajador::query()->findOrFail($data['sancionTrabajadorId']);
        $this->authorize('view', $worker);

        $attributes = [
            'fecha' => $data['sancionFecha'],
            'tipo' => $data['sancionTipo'],
            'motivo' => $data['sancionMotivo'],
        ];

        if ($this->sancionAdjunto !== null) {
            $path = $this->sancionAdjunto->store('sanciones/adjuntos', 'public');
            abort_unless(is_string($path), 500, 'No se pudo almacenar el documento adjunto.');
            $attributes['adjunto'] = $path;
        }

        $worker->sanciones()->create($attributes);

        $this->resetSancionForm();
        $this->resetPage('sancionesPage');
        session()->flash('success', 'La sanción quedó registrada correctamente.');
    }

    private function resetSancionForm(): void
    {
        $this->reset([
            'sancionTrabajadorId',
            'sancionFecha',
            'sancionTipo',
            'sancionMotivo',
            'sancionAdjunto',
        ]);
        $this->sancionFormOpen = false;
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

        $sanciones = null;
        $trabajadoresParaSanciones = collect();
        if ($this->section === 'sanciones') {
            $this->authorize('viewAny', Sancion::class);
            $sanctionSearch = '%'.trim($this->sancionSearch).'%';
            $sanciones = Sancion::query()
                ->with('trabajador')
                ->when(
                    filled($this->sancionSearch),
                    fn (Builder $query): Builder => $query->where(
                        fn (Builder $search): Builder => $search
                            ->where('tipo', 'like', $sanctionSearch)
                            ->orWhereHas('trabajador', fn (Builder $worker): Builder => $worker
                                ->where('nt', 'like', $sanctionSearch)
                                ->orWhere('nombre', 'like', $sanctionSearch)
                                ->orWhere('apellido_paterno', 'like', $sanctionSearch)
                                ->orWhere('apellido_materno', 'like', $sanctionSearch)),
                    ),
                )
                ->orderByDesc('fecha')
                ->orderByDesc('id')
                ->paginate($this->perPage, ['*'], 'sancionesPage');

            if ($this->sancionFormOpen) {
                $trabajadoresParaSanciones = Trabajador::query()
                    ->orderBy('apellido_paterno')
                    ->orderBy('apellido_materno')
                    ->orderBy('nombre')
                    ->get(['id', 'nt', 'nombre', 'apellido_paterno', 'apellido_materno']);
            }
        }

        $catalogoCursos = null;
        $catalogosParaAsignar = collect();
        if ($this->section === 'catalogo-cursos') {
            $this->authorize('viewAny', CursoCatalogo::class);
            $catalogSearch = '%'.trim($this->catalogoCursoSearch).'%';
            $catalogoCursos = CursoCatalogo::query()
                ->when(
                    filled($this->catalogoCursoSearch),
                    fn (Builder $query): Builder => $query->where(
                        fn (Builder $search): Builder => $search
                            ->where('tema', 'like', $catalogSearch)
                            ->orWhere('instructor', 'like', $catalogSearch)
                            ->orWhere('seccion', 'like', $catalogSearch)
                            ->orWhere('tipo', 'like', $catalogSearch),
                    ),
                )
                ->orderBy('seccion')
                ->orderBy('tema')
                ->orderBy('id')
                ->paginate($this->perPage, ['*'], 'catalogoCursosPage');
        }

        $cursos = null;
        $trabajadoresParaCursos = collect();
        if ($this->section === 'cursos-realizados') {
            $this->authorize('viewAny', Curso::class);
            $courseSearch = '%'.trim($this->cursoSearch).'%';
            $cursos = Curso::query()
                ->with(['trabajador', 'catalogo'])
                ->when(
                    filled($this->cursoSearch),
                    fn (Builder $query): Builder => $query->where(
                        fn (Builder $search): Builder => $search
                            ->where('tema', 'like', $courseSearch)
                            ->orWhere('instructor', 'like', $courseSearch)
                            ->orWhereHas('trabajador', fn (Builder $worker): Builder => $worker
                                ->where('nt', 'like', $courseSearch)
                                ->orWhere('nombre', 'like', $courseSearch)
                                ->orWhere('apellido_paterno', 'like', $courseSearch)
                                ->orWhere('apellido_materno', 'like', $courseSearch)),
                    ),
                )
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->paginate($this->perPage, ['*'], 'cursosPage');

            if ($this->cursoFormOpen) {
                $trabajadoresParaCursos = Trabajador::query()
                    ->orderBy('apellido_paterno')
                    ->orderBy('apellido_materno')
                    ->orderBy('nombre')
                    ->get(['id', 'nt', 'nombre', 'apellido_paterno', 'apellido_materno']);
                $catalogosParaAsignar = CursoCatalogo::query()
                    ->orderBy('seccion')
                    ->orderBy('tema')
                    ->orderBy('id')
                    ->get();
            }
        }
        $cursoActual = null;
        if ($this->section === 'cursos-realizados' && $this->cursoFormOpen && $this->cursoId !== null) {
            $cursoActual = Curso::query()->findOrFail($this->cursoId);
            $this->authorize('update', $cursoActual);
        }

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
            'sanciones' => $sanciones,
            'trabajadoresParaSanciones' => $trabajadoresParaSanciones,
            'catalogoCursos' => $catalogoCursos,
            'catalogosParaAsignar' => $catalogosParaAsignar,
            'cursos' => $cursos,
            'trabajadoresParaCursos' => $trabajadoresParaCursos,
            'tiposCurso' => CursoCatalogo::TIPOS,
            'seccionesCurso' => CursoCatalogo::SECCIONES,
            'cursoActual' => $cursoActual,
        ])->layout('layouts.app', [
            'title' => 'Gerencia de Psicología',
        ]);
    }
}