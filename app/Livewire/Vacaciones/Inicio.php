<?php

namespace App\Livewire\Vacaciones;

use App\Models\HistorialTrabajador;
use App\Models\Incapacidad;
use App\Models\Trabajador;
use App\Models\Vacacion;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class Inicio extends Component
{
    use AuthorizesRequests;
    use WithPagination;

    public string $section = 'inicio';
    public string $vacacionesSearch = '';
    public string $vacacionesFilter = 'activas';
    public string $historialVacacionesSearch = '';
    public string $historialVacacionesYear = '';
    public string $historialVacacionesMonth = '';
    public string $workersSearch = '';
    public int $vacacionesPerPage = 10;
    public int $workersPerPage = 10;
    public ?int $vacacionId = null;
    public bool $mostrarFormularioVacacion = false;

    public array $form = [
        'trabajador_id' => '',
        'fecha_inicio' => '',
        'fecha_fin' => '',
        'dias' => '',
        'tipo' => '',
    ];

    #[Locked]
    public ?int $returnToExpedienteWorkerId = null;

    public function mount(): void
    {
        $this->authorizeGerencia();

        if (request()->boolean('desde_expediente')) {
            $vacacionId = filter_var(request()->query('editar_vacacion'), FILTER_VALIDATE_INT);
            $workerId = filter_var(request()->query('trabajador'), FILTER_VALIDATE_INT);
            $vacacion = Vacacion::query()->findOrFail($vacacionId ?: 0);
            abort_unless($workerId && $vacacion->trabajador_id === $workerId, 404);

            $this->returnToExpedienteWorkerId = $workerId;
            $this->editVacacion($vacacion->id);
        }
    }

    public function updatedForm(mixed $value, ?string $key = null): void
    {
        if (in_array($key, ['fecha_inicio', 'fecha_fin', 'dias'], true)) {
            $this->recalcularDias();
        }
    }

    public function updatingVacacionesSearch(): void
    {
        $this->resetPage('vacacionesPage');
    }

    public function updatingVacacionesFilter(): void
    {
        $this->resetPage('vacacionesPage');
    }

    public function updatingHistorialVacacionesSearch(): void
    {
        $this->resetPage('historialVacacionesPage');
    }

    public function updatingHistorialVacacionesYear(): void
    {
        $this->resetPage('historialVacacionesPage');
    }

    public function updatingHistorialVacacionesMonth(): void
    {
        $this->resetPage('historialVacacionesPage');
    }

    public function updatingWorkersSearch(): void
    {
        $this->resetPage('workersPage');
    }

    public function updatingVacacionesPerPage(): void
    {
        $this->resetPage('vacacionesPage');
        $this->resetPage('historialVacacionesPage');
    }

    public function updatingWorkersPerPage(): void
    {
        $this->resetPage('workersPage');
    }

    public function openSection(string $section): void
    {
        $this->authorizeGerencia();
        abort_unless(in_array($section, ['inicio', 'vacaciones', 'historial', 'expedientes', 'reportes'], true), 404);
        $this->authorizeSection($section);

        $this->section = $section;
        $this->mostrarFormularioVacacion = false;
        $this->vacacionId = null;
        if ($section === 'vacaciones') {
            $this->resetPage('vacacionesPage');
        } elseif ($section === 'historial') {
            $this->resetPage('historialVacacionesPage');
        } elseif ($section === 'expedientes') {
            $this->resetPage('workersPage');
        }
        $this->resetValidation();
    }

    public function createVacacion(): void
    {
        $this->authorizeGerencia();
        $this->authorizeSection('vacaciones');
        $this->authorize('create', Vacacion::class);
        $this->authorize('viewAny', HistorialTrabajador::class);

        $this->section = 'vacaciones';
        $this->vacacionId = null;
        $this->mostrarFormularioVacacion = true;
        $this->form = $this->emptyVacacionForm();
        $this->resetValidation();
    }

    public function editVacacion(int $vacacionId): void
    {
        $this->authorizeGerencia();
        $this->authorizeSection('vacaciones');

        $vacacion = Vacacion::query()->findOrFail($vacacionId);
        $this->authorize('view', $vacacion);
        $this->authorize('update', $vacacion);
        $this->authorize('viewAny', HistorialTrabajador::class);

        $this->section = 'vacaciones';
        $this->vacacionId = $vacacion->id;
        $this->mostrarFormularioVacacion = true;
        $this->form = [
            'trabajador_id' => (string) $vacacion->trabajador_id,
            'fecha_inicio' => $vacacion->fecha_inicio->format('Y-m-d'),
            'fecha_fin' => $vacacion->fecha_fin->format('Y-m-d'),
            'dias' => (string) $vacacion->dias,
            'tipo' => $vacacion->tipo,
        ];
        $this->recalcularDias();
        $this->resetValidation();
    }

    public function cancelVacacionForm(): void
    {
        $this->authorizeGerencia();
        $this->mostrarFormularioVacacion = false;
        $this->vacacionId = null;
        $this->form = $this->emptyVacacionForm();
        $this->resetValidation();
    }

    public function saveVacacion(): void
    {
        $this->authorizeGerencia();
        $this->authorizeSection('vacaciones');
        $this->authorize('viewAny', HistorialTrabajador::class);

        if ($this->vacacionId === null) {
            $this->authorize('create', Vacacion::class);
        } else {
            $vacacion = Vacacion::query()->findOrFail($this->vacacionId);
            $this->authorize('view', $vacacion);
            $this->authorize('update', $vacacion);
        }

        $validated = $this->validate([
            'form.trabajador_id' => ['required', 'integer', Rule::exists('trabajadors', 'id')],
            'form.fecha_inicio' => ['required', 'date'],
            'form.fecha_fin' => ['required', 'date', 'after_or_equal:form.fecha_inicio'],
            'form.tipo' => ['required', 'string', 'max:50'],
        ])['form'];
        if (
            $this->returnToExpedienteWorkerId !== null
            && (int) $validated['trabajador_id'] !== $this->returnToExpedienteWorkerId
        ) {
            abort(404);
        }

        $incapacityOverlap = $this->vacationOverlapsIncapacity(
            (int) $validated['trabajador_id'],
            $validated['fecha_inicio'],
            $validated['fecha_fin'],
        );

        if ($this->vacacionId === null) {
            Vacacion::crearConFolio($validated);
        } else {
            $vacacion->fill($validated)->save();
        }
        $this->mostrarFormularioVacacion = false;
        $this->vacacionId = null;
        $this->form = $this->emptyVacacionForm();
        $this->resetListPages();
        session()->flash(
            'status',
            'Vacación guardada correctamente.'
                .($incapacityOverlap ? ' Advertencia: el periodo se superpone con una incapacidad registrada.' : ''),
        );

        if ($this->returnToExpedienteWorkerId !== null) {
            redirect()->route('trabajadores.expediente', [
                'trabajador' => $this->returnToExpedienteWorkerId,
                'seccion' => 'vacaciones',
            ]);
        }
    }

    public function render()
    {
        $this->authorizeGerencia();
        $this->authorizeSection($this->section);

        $user = auth()->user();
        $canViewVacaciones = $user->can('viewAny', Vacacion::class);
        $canViewTrabajadores = $user->can('viewAny', Trabajador::class);
        $canViewHistorial = $user->can('viewAny', HistorialTrabajador::class);
        $canViewExpedientes = $canViewTrabajadores && $canViewHistorial;
        $canCreateVacaciones = $canViewVacaciones
            && $user->can('create', Vacacion::class)
            && $canViewTrabajadores
            && $canViewHistorial;
        $vacacionesPerPage = in_array($this->vacacionesPerPage, [10, 25, 50, 100], true)
            ? $this->vacacionesPerPage
            : 10;
        $workersPerPage = in_array($this->workersPerPage, [10, 25, 50, 100], true)
            ? $this->workersPerPage
            : 10;

        $vacaciones = $this->section === 'vacaciones' && $canViewVacaciones && $canViewTrabajadores
            ? $this->searchVacaciones(
                $this->vacacionesFilter === 'proximas'
                    ? Vacacion::query()->with('trabajador')->proximas()
                    : ($this->vacacionesFilter === 'en-curso'
                        ? Vacacion::query()->with('trabajador')->enCurso()
                        : Vacacion::query()->with('trabajador')->operativas()),
                $canViewHistorial,
            )
                ->orderByDesc('fecha_inicio')
                ->orderByDesc('id')
                ->paginate($vacacionesPerPage, ['*'], 'vacacionesPage')
            : null;

        $historialVacaciones = $this->section === 'historial' && $canViewVacaciones && $canViewTrabajadores
            ? $this->searchVacaciones(
                $this->filterHistorialVacaciones(Vacacion::query()->with('trabajador')->historicas()),
                $canViewHistorial,
                $this->historialVacacionesSearch,
            )
                ->orderByDesc('fecha_fin')
                ->orderByDesc('id')
                ->paginate($vacacionesPerPage, ['*'], 'historialVacacionesPage')
            : null;

        $workers = $this->section === 'expedientes' && $canViewExpedientes
            ? $this->searchHistory($this->latestEffectiveHistoryQuery($canViewVacaciones), $canViewVacaciones)
                ->orderBy('historial_trabajadores.trabajador_id')
                ->orderBy('historial_trabajadores.id')
                ->paginate($workersPerPage, ['*'], 'workersPage')
            : null;

        if ($canViewHistorial && $vacaciones) {
            $currentHistories = $this->latestEffectiveHistoryQuery()
                ->whereIn('historial_trabajadores.trabajador_id', $vacaciones->getCollection()->pluck('trabajador_id'))
                ->get()
                ->keyBy('trabajador_id');

            foreach ($vacaciones as $vacacion) {
                $vacacion->trabajador?->setRelation(
                    'currentHistorial',
                    $currentHistories->get($vacacion->trabajador_id),
                );
            }
        }

        $vacacionWorkers = collect();
        if ($this->mostrarFormularioVacacion && $canViewTrabajadores && $canViewHistorial) {
            $vacacionWorkers = Trabajador::query()
                ->select(['id', 'nt', 'nombre', 'apellido_paterno', 'apellido_materno'])
                ->whereIn('id', $this->activeHistoryQuery()->select('trabajador_id'))
                ->orderBy('apellido_paterno')
                ->orderBy('nombre')
                ->orderBy('id')
                ->get();

            if ($this->vacacionId !== null) {
                $currentWorker = Vacacion::query()
                    ->with('trabajador:id,nt,nombre,apellido_paterno,apellido_materno')
                    ->findOrFail($this->vacacionId)
                    ->trabajador;

                if ($currentWorker && ! $vacacionWorkers->contains('id', $currentWorker->id)) {
                    $vacacionWorkers->push($currentWorker);
                }
            }
        }

        $recentVacaciones = $this->section === 'inicio' && $canViewVacaciones && $canViewTrabajadores
            ? Vacacion::query()
                ->with('trabajador')
                ->enCurso()
                ->orderBy('fecha_inicio')
                ->orderBy('id')
                ->limit(5)
                ->get()
            : collect();

        $upcomingVacaciones = $this->section === 'inicio' && $canViewVacaciones && $canViewTrabajadores
            ? Vacacion::query()
                ->with('trabajador')
                ->proximas()
                ->orderBy('fecha_inicio')
                ->orderBy('id')
                ->limit(5)
                ->get()
            : collect();
        $incapacityOverlap = $this->mostrarFormularioVacacion
            && is_numeric($this->form['trabajador_id'] ?? null)
            && is_string($this->form['fecha_inicio'] ?? null)
            && is_string($this->form['fecha_fin'] ?? null)
            && Carbon::hasFormat($this->form['fecha_inicio'], 'Y-m-d')
            && Carbon::hasFormat($this->form['fecha_fin'], 'Y-m-d')
            && Carbon::parse($this->form['fecha_fin'])->gte(Carbon::parse($this->form['fecha_inicio']))
                ? $this->vacationOverlapsIncapacity(
                    (int) $this->form['trabajador_id'],
                    $this->form['fecha_inicio'],
                    $this->form['fecha_fin'],
                )
                : false;

        return view('livewire.vacaciones.inicio', [
            'vacaciones' => $vacaciones,
            'historialVacaciones' => $historialVacaciones,
            'workers' => $workers,
            'vacacionWorkers' => $vacacionWorkers,
            'recentVacaciones' => $recentVacaciones,
            'upcomingVacaciones' => $upcomingVacaciones,
            'incapacityOverlap' => $incapacityOverlap,
            'currentVacacionesCount' => $this->section === 'inicio' && $canViewVacaciones && $canViewTrabajadores
                ? Vacacion::query()->enCurso()->count()
                : null,
            'activeWorkersCount' => $this->section === 'inicio' && $canViewExpedientes
                ? $this->activeHistoryQuery()->count()
                : null,
            'vacacionesCount' => $this->section === 'inicio' && $canViewVacaciones
                ? Vacacion::query()->count()
                : null,
            'canViewVacaciones' => $canViewVacaciones && $canViewTrabajadores,
            'canViewHistorial' => $canViewHistorial,
            'canViewExpedientes' => $canViewExpedientes,
            'canCreateVacaciones' => $canCreateVacaciones,
            'vacacionesPerPage' => $vacacionesPerPage,
            'workersPerPage' => $workersPerPage,
            'historialVacacionesYear' => $this->historialVacacionesYear,
        ])->layout('layouts.app', [
            'title' => 'CH/Vacaciones | Capital Humano',
        ]);
    }

    private function emptyVacacionForm(): array
    {
        return [
            'trabajador_id' => '',
            'fecha_inicio' => '',
            'fecha_fin' => '',
            'dias' => '',
            'tipo' => '',
        ];
    }

    private function vacationOverlapsIncapacity(int $trabajadorId, string $inicio, string $termino): bool
    {
        return Incapacidad::query()
            ->where('trabajador_id', $trabajadorId)
            ->superpuestaCon($inicio, $termino)
            ->exists();
    }

    private function recalcularDias(): void
    {
        $fechaInicio = $this->form['fecha_inicio'] ?? '';
        $fechaFin = $this->form['fecha_fin'] ?? '';

        if (
            ! is_string($fechaInicio)
            || ! is_string($fechaFin)
            || ! Carbon::hasFormat($fechaInicio, 'Y-m-d')
            || ! Carbon::hasFormat($fechaFin, 'Y-m-d')
        ) {
            $this->form['dias'] = '';

            return;
        }

        $inicio = Carbon::parse($fechaInicio)->startOfDay();
        $fin = Carbon::parse($fechaFin)->startOfDay();

        $this->form['dias'] = $fin->lt($inicio)
            ? ''
            : (string) ($inicio->diffInDays($fin) + 1);
    }

    private function authorizeSection(string $section): void
    {
        if (in_array($section, ['vacaciones', 'historial', 'reportes'], true)) {
            $this->authorize('viewAny', Vacacion::class);
            $this->authorize('viewAny', Trabajador::class);
        }

        if ($section === 'expedientes') {
            $this->authorize('viewAny', Trabajador::class);
            $this->authorize('viewAny', HistorialTrabajador::class);
        }
    }

    private function authorizeGerencia(): void
    {
        abort_unless(auth()->check(), 401);
        abort_unless(
            auth()->user()->gerencia?->nombre === 'CH/Vacaciones',
            403,
            'No tienes acceso al módulo de CH/Vacaciones.',
        );
    }

    private function resetListPages(): void
    {
        $this->resetPage('vacacionesPage');
        $this->resetPage('historialVacacionesPage');
        $this->resetPage('workersPage');
    }

    private function latestEffectiveHistoryQuery(bool $withVacationCount = false): Builder
    {
        $today = today()->toDateString();

        return HistorialTrabajador::query()
            ->select([
                'historial_trabajadores.id',
                'historial_trabajadores.trabajador_id',
                'historial_trabajadores.obra_id',
                'historial_trabajadores.departamento_id',
                'historial_trabajadores.puesto_id',
                'historial_trabajadores.fecha_inicio',
                'historial_trabajadores.fecha_fin',
                'historial_trabajadores.activo',
            ])
            ->with([
                'trabajador' => function (BelongsTo $query) use ($withVacationCount): void {
                    if ($withVacationCount) {
                        $query->withCount('vacaciones');
                    }
                },
                'obra',
                'departamento',
                'puesto',
            ])
            ->whereDate('historial_trabajadores.fecha_inicio', '<=', $today)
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
            });
    }

    private function activeHistoryQuery(): Builder
    {
        return $this->latestEffectiveHistoryQuery()
            ->vigente();
    }

    private function searchVacaciones(
        Builder $query,
        bool $canViewHistorial,
        ?string $search = null,
    ): Builder
    {
        $search = $search ?? $this->vacacionesSearch;
        if (trim($search) === '') {
            return $query;
        }

        $term = '%'.trim($search).'%';

        return $query->where(function (Builder $searchQuery) use ($term, $canViewHistorial): void {
            $searchQuery->where('folio', 'like', $term)
                ->orWhereHas('trabajador', function (Builder $workerQuery) use ($term): void {
                    $workerQuery->where('nombre', 'like', $term)
                        ->orWhere('apellido_paterno', 'like', $term)
                        ->orWhere('apellido_materno', 'like', $term)
                        ->orWhere('nt', 'like', $term)
                        ->orWhere('nss', 'like', $term)
                        ->orWhere('curp', 'like', $term);
                });

            if ($canViewHistorial) {
                $searchQuery->orWhereHas('trabajador.historialLaboral.obra', fn (Builder $obraQuery): Builder =>
                    $obraQuery->where('nombre', 'like', $term)
                );
            }
        });
    }

    private function filterHistorialVacaciones(Builder $query): Builder
    {
        if (preg_match('/^\d{4}$/', $this->historialVacacionesYear) === 1) {
            $query->whereYear('fecha_fin', $this->historialVacacionesYear);
        }

        if (preg_match('/^(0?[1-9]|1[0-2])$/', $this->historialVacacionesMonth) === 1) {
            $query->whereMonth('fecha_fin', (int) $this->historialVacacionesMonth);
        }

        return $query;
    }

    private function searchHistory(Builder $query, bool $canViewVacaciones): Builder
    {
        if (trim($this->workersSearch) === '') {
            return $query;
        }

        $term = '%'.trim($this->workersSearch).'%';

        return $query->where(function (Builder $searchQuery) use ($term, $canViewVacaciones): void {
            $searchQuery->whereHas('trabajador', function (Builder $workerQuery) use ($term, $canViewVacaciones): void {
                $workerQuery->where('nombre', 'like', $term)
                    ->orWhere('apellido_paterno', 'like', $term)
                    ->orWhere('apellido_materno', 'like', $term)
                    ->orWhere('nt', 'like', $term)
                    ->orWhere('nss', 'like', $term)
                    ->orWhere('curp', 'like', $term);

                if ($canViewVacaciones) {
                    $workerQuery->orWhereHas('vacaciones', fn (Builder $vacacionQuery): Builder =>
                        $vacacionQuery->where('folio', 'like', $term)
                    );
                }
            })->orWhereHas('obra', fn (Builder $obraQuery): Builder =>
                $obraQuery->where('nombre', 'like', $term)
            )->orWhereHas('departamento', fn (Builder $departmentQuery): Builder =>
                $departmentQuery->where('nombre', 'like', $term)
            )->orWhereHas('puesto', fn (Builder $positionQuery): Builder =>
                $positionQuery->where('nombre', 'like', $term)
            );
        });
    }
}
