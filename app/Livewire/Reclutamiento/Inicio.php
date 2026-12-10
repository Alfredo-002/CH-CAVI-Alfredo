<?php

namespace App\Livewire\Reclutamiento;

use App\Models\Departamento;
use App\Models\EquipoElectronico;
use App\Models\HistorialTrabajador;
use App\Models\Obra;
use App\Models\Puesto;
use App\Models\Trabajador;
use App\Models\Vacante;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithPagination;

class Inicio extends Component
{
    use AuthorizesRequests;
    use WithPagination;

    public string $section = 'inicio';
    public string $search = '';
    public int $perPage = 10;

    public string $obraNombre = '';
    public ?int $obraId = null;
    public string $obraSearch = '';
    public int $obrasPerPage = 10;
    public bool $showObras = false;
    public string $obrasStatus = 'activos';

    public string $departamentoNombre = '';
    public ?int $departamentoId = null;
    public string $departamentoSearch = '';
    public int $departamentosPerPage = 10;
    public bool $showDepartamentos = false;
    public string $departamentosStatus = 'activos';

    public string $puestoNombre = '';
    public ?int $puestoId = null;
    public string $puestoSearch = '';
    public int $puestosPerPage = 10;
    public bool $showPuestos = false;
    public string $puestosStatus = 'activos';

    public bool $catalogWorkersOpen = false;
    public string $catalogWorkersType = '';
    public ?int $catalogWorkersId = null;
    public string $catalogWorkersSearch = '';
    public string $catalogWorkersStatus = 'vigentes';

    public function mount(): void
    {
        abort_unless(auth()->check(), 401);

        abort_unless(
            auth()->user()->gerencia?->nombre === 'Reclutamiento',
            403,
            'No tienes acceso al módulo de Reclutamiento.'
        );
    }

    public function updatingSearch(): void
    {
        $this->resetPage('trabajadoresPage');
    }

    public function updatingPerPage(): void
    {
        $this->resetPage('trabajadoresPage');
    }

    public function updatingObraSearch(): void
    {
        $this->resetPage('obrasCatalogPage');
    }

    public function updatingObrasPerPage(): void
    {
        $this->resetPage('obrasCatalogPage');
    }

    public function updatingObrasStatus(): void
    {
        $this->resetPage('obrasCatalogPage');
    }

    public function updatingDepartamentoSearch(): void
    {
        $this->resetPage('departamentosCatalogPage');
    }

    public function updatingDepartamentosPerPage(): void
    {
        $this->resetPage('departamentosCatalogPage');
    }

    public function updatingDepartamentosStatus(): void
    {
        $this->resetPage('departamentosCatalogPage');
    }

    public function updatingPuestoSearch(): void
    {
        $this->resetPage('puestosCatalogPage');
    }

    public function updatingPuestosPerPage(): void
    {
        $this->resetPage('puestosCatalogPage');
    }

    public function updatingPuestosStatus(): void
    {
        $this->resetPage('puestosCatalogPage');
    }

    public function updatingCatalogWorkersSearch(): void
    {
        $this->resetPage('catalogWorkersPage');
    }

    public function updatingCatalogWorkersStatus(): void
    {
        $this->resetPage('catalogWorkersPage');
    }

    public function openSection(string $section): void
    {
        $allowed = [
            'inicio',
            'trabajadores',
            'catalogos',
            'reportes',
        ];

        abort_unless(in_array($section, $allowed, true), 404);

        match ($section) {
            'trabajadores' => $this->authorize(
                'viewAny',
                Trabajador::class
            ),

            'catalogos' => $this->authorizeCatalogos(),
            'reportes' => $this->authorize('viewAny', Trabajador::class),

            default => null,
        };

        $this->section = $section;
        $this->search = '';

        $this->cerrarTodosLosFormularios();

        $this->resetPage('trabajadoresPage');
        $this->resetPage('obrasCatalogPage');
        $this->resetPage('departamentosCatalogPage');
        $this->resetPage('puestosCatalogPage');
        $this->closeCatalogWorkers();

        $this->resetValidation();
    }

    public function registrarTrabajador()
    {
        $this->authorize('create', Trabajador::class);

        return redirect()->route(
            'trabajadores.index',
            ['crear' => 1]
        );
    }

    public function toggleCatalogAdmin(string $catalog): void
    {
        $model = match ($catalog) {
            'obras' => Obra::class,
            'departamentos' => Departamento::class,
            'puestos' => Puesto::class,
            default => abort(404),
        };

        $this->authorize('viewAny', $model);

        match ($catalog) {
            'obras' => $this->showObras = ! $this->showObras,
            'departamentos' => $this->showDepartamentos = ! $this->showDepartamentos,
            'puestos' => $this->showPuestos = ! $this->showPuestos,
        };
    }

    public function showCatalogWorkers(string $catalogType, int $catalogId): void
    {
        $catalog = $this->findCatalog($catalogType, $catalogId);

        $this->authorize('view', $catalog);
        $this->authorize('viewAny', Trabajador::class);
        $this->authorize('viewAny', HistorialTrabajador::class);

        $this->catalogWorkersType = $catalogType;
        $this->catalogWorkersId = $catalogId;
        $this->catalogWorkersSearch = '';
        $this->catalogWorkersStatus = 'vigentes';
        $this->catalogWorkersOpen = true;
        match ($catalogType) {
            'obras' => $this->showObras = true,
            'departamentos' => $this->showDepartamentos = true,
            'puestos' => $this->showPuestos = true,
        };
        $this->resetPage('catalogWorkersPage');
    }

    public function closeCatalogWorkers(): void
    {
        $this->catalogWorkersOpen = false;
        $this->catalogWorkersType = '';
        $this->catalogWorkersId = null;
        $this->catalogWorkersSearch = '';
        $this->catalogWorkersStatus = 'vigentes';
        $this->resetPage('catalogWorkersPage');
    }

    public function deleteCatalog(string $catalogType, int $catalogId): void
    {
        DB::transaction(function () use ($catalogType, $catalogId): void {
            $catalog = $this->findCatalog($catalogType, $catalogId, true);
            $this->authorize('delete', $catalog);

            if ($this->catalogHasReferences($catalogType, $catalog)) {
                throw ValidationException::withMessages([
                    'catalogAction' => 'No se puede eliminar porque este registro está siendo utilizado.',
                ]);
            }

            $catalog->delete();
        });

        $this->resetPage($this->catalogPaginator($catalogType));
        session()->flash('status', 'Registro de catálogo eliminado correctamente.');
    }

    public function deactivateCatalog(string $catalogType, int $catalogId): void
    {
        DB::transaction(function () use ($catalogType, $catalogId): void {
            $catalog = $this->findCatalog($catalogType, $catalogId, true);
            $this->authorize('update', $catalog);

            if (! $this->catalogHasReferences($catalogType, $catalog)) {
                throw ValidationException::withMessages([
                    'catalogAction' => 'Este catálogo no tiene relaciones y puede eliminarse en lugar de desactivarse.',
                ]);
            }

            $catalog->update(['activo' => false]);
        });

        $this->resetPage($this->catalogPaginator($catalogType));
        session()->flash('status', 'Catálogo desactivado; sus referencias históricas se conservaron.');
    }

    public function reactivateCatalog(string $catalogType, int $catalogId): void
    {
        DB::transaction(function () use ($catalogType, $catalogId): void {
            $catalog = $this->findCatalog($catalogType, $catalogId, true);
            $this->authorize('update', $catalog);
            $catalog->update(['activo' => true]);
        });

        $this->resetPage($this->catalogPaginator($catalogType));
        session()->flash('status', 'Catálogo reactivado correctamente.');
    }

    public function saveObra(): void
    {
        $obra = null;

        if ($this->obraId !== null) {
            $obra = Obra::query()->findOrFail($this->obraId);

            $this->authorize('update', $obra);
        } else {
            $this->authorize('create', Obra::class);
        }

        $validated = $this->validate([
            'obraNombre' => [
                'required',
                'string',
                'max:255',
            ],
        ]);

        if ($obra !== null) {
            $obra->update([
                'nombre' => trim($validated['obraNombre']),
            ]);

            $message = 'Obra actualizada correctamente.';
        } else {
            Obra::query()->create([
                'nombre' => trim($validated['obraNombre']),
            ]);

            $message = 'Obra registrada correctamente.';
        }

        $this->obraId = null;
        $this->obraNombre = '';

        $this->resetPage('obrasCatalogPage');
        $this->resetValidation();

        session()->flash('status', $message);
    }

    public function editObra(int $obraId): void
    {
        $obra = Obra::query()->findOrFail($obraId);

        $this->authorize('update', $obra);

        $this->obraId = $obra->id;
        $this->obraNombre = $obra->nombre;
        $this->showObras = true;

        $this->resetValidation();
    }

    public function saveDepartamento(): void
    {
        $departamento = null;

        if ($this->departamentoId !== null) {
            $departamento = Departamento::query()
                ->findOrFail($this->departamentoId);

            $this->authorize('update', $departamento);
        } else {
            $this->authorize('create', Departamento::class);
        }

        $validated = $this->validate([
            'departamentoNombre' => [
                'required',
                'string',
                'max:255',
            ],
        ]);

        if ($departamento !== null) {
            $departamento->update([
                'nombre' => trim($validated['departamentoNombre']),
            ]);

            $message = 'Departamento actualizado correctamente.';
        } else {
            Departamento::query()->create([
                'nombre' => trim($validated['departamentoNombre']),
            ]);

            $message = 'Departamento registrado correctamente.';
        }

        $this->departamentoId = null;
        $this->departamentoNombre = '';

        $this->resetPage('departamentosCatalogPage');
        $this->resetValidation();

        session()->flash('status', $message);
    }

    public function editDepartamento(int $departamentoId): void
    {
        $departamento = Departamento::query()
            ->findOrFail($departamentoId);

        $this->authorize('update', $departamento);

        $this->departamentoId = $departamento->id;
        $this->departamentoNombre = $departamento->nombre;
        $this->showDepartamentos = true;

        $this->resetValidation();
    }

    public function savePuesto(): void
    {
        $puesto = null;

        if ($this->puestoId !== null) {
            $puesto = Puesto::query()->findOrFail($this->puestoId);

            $this->authorize('update', $puesto);
        } else {
            $this->authorize('create', Puesto::class);
        }

        $validated = $this->validate([
            'puestoNombre' => [
                'required',
                'string',
                'max:255',
            ],
        ]);

        if ($puesto !== null) {
            $puesto->update([
                'nombre' => trim($validated['puestoNombre']),
            ]);

            $message = 'Puesto actualizado correctamente.';
        } else {
            Puesto::query()->create([
                'nombre' => trim($validated['puestoNombre']),
            ]);

            $message = 'Puesto registrado correctamente.';
        }

        $this->puestoId = null;
        $this->puestoNombre = '';

        $this->resetPage('puestosCatalogPage');
        $this->resetValidation();

        session()->flash('status', $message);
    }

    public function editPuesto(int $puestoId): void
    {
        $puesto = Puesto::query()->findOrFail($puestoId);

        $this->authorize('update', $puesto);

        $this->puestoId = $puesto->id;
        $this->puestoNombre = $puesto->nombre;
        $this->showPuestos = true;

        $this->resetValidation();
    }

    private function cerrarTodosLosFormularios(): void
    {
        $this->resetCatalogForms();
    }

    private function resetCatalogForms(): void
    {
        $this->obraId = null;
        $this->obraNombre = '';
        $this->showObras = false;

        $this->departamentoId = null;
        $this->departamentoNombre = '';
        $this->showDepartamentos = false;

        $this->puestoId = null;
        $this->puestoNombre = '';
        $this->showPuestos = false;
    }

    public function render()
    {
        if ($this->section === 'catalogos') {
            $this->authorizeCatalogos();
        }

        $user = auth()->user();

        $canViewObras = $user->can(
            'viewAny',
            Obra::class
        );

        $canViewDepartamentos = $user->can(
            'viewAny',
            Departamento::class
        );

        $canViewPuestos = $user->can(
            'viewAny',
            Puesto::class
        );

        $trabajadores = Trabajador::query()
            ->with([
                'tipoSangre',
                'historialLaboral' => function ($query): void {
                    $query
                        ->with([
                            'gerenciaTrabajador',
                            'gerencia',
                            'departamento',
                            'obra',
                            'puesto',
                        ])
                        ->orderByDesc('fecha_inicio')
                        ->orderByDesc('id');
                },
            ])
            ->when(
                $this->section === 'trabajadores'
                && filled($this->search),
                function ($query): void {
                    $search = '%' . trim($this->search) . '%';

                    $query->where(
                        function ($query) use ($search): void {
                            $query
                                ->where('nt', 'like', $search)
                                ->orWhere('nombre', 'like', $search)
                                ->orWhere('apellido_paterno', 'like', $search)
                                ->orWhere('apellido_materno', 'like', $search)
                                ->orWhere('curp', 'like', $search)
                                ->orWhere('nss', 'like', $search)
                                ->orWhere('lugar_nacimiento', 'like', $search);
                        }
                    );
                }
            )
            ->orderBy('apellido_paterno')
            ->orderBy('apellido_materno')
            ->orderBy('nombre')
            ->paginate(
                $this->perPage,
                ['*'],
                'trabajadoresPage'
            );

        $obrasCatalogo =
            $this->section === 'catalogos'
            && $canViewObras
            && $this->showObras
                ? $this->catalogAdminQuery('obras', $this->obrasStatus)
                    ->when(
                        filled($this->obraSearch),
                        fn ($query) => $query->where(
                            'nombre',
                            'like',
                            '%' . trim($this->obraSearch) . '%'
                        )
                    )
                    ->orderBy('nombre')
                    ->orderBy('id')
                    ->paginate(
                        $this->obrasPerPage,
                        ['*'],
                        'obrasCatalogPage'
                    )
                : null;

        $departamentosCatalogo =
            $this->section === 'catalogos'
            && $canViewDepartamentos
            && $this->showDepartamentos
                ? $this->catalogAdminQuery('departamentos', $this->departamentosStatus)
                    ->when(
                        filled($this->departamentoSearch),
                        fn ($query) => $query->where(
                            'nombre',
                            'like',
                            '%' . trim($this->departamentoSearch) . '%'
                        )
                    )
                    ->orderBy('nombre')
                    ->orderBy('id')
                    ->paginate(
                        $this->departamentosPerPage,
                        ['*'],
                        'departamentosCatalogPage'
                    )
                : null;

        $puestosCatalogo =
            $this->section === 'catalogos'
            && $canViewPuestos
            && $this->showPuestos
                ? $this->catalogAdminQuery('puestos', $this->puestosStatus)
                    ->when(
                        filled($this->puestoSearch),
                        fn ($query) => $query->where(
                            'nombre',
                            'like',
                            '%' . trim($this->puestoSearch) . '%'
                        )
                    )
                    ->orderBy('nombre')
                    ->orderBy('id')
                    ->paginate(
                        $this->puestosPerPage,
                        ['*'],
                        'puestosCatalogPage'
                    )
                : null;

        $catalogWorkers = null;
        $catalogWorkersCatalog = null;

        if ($this->catalogWorkersOpen) {
            $catalogWorkersCatalog = $this->findCatalog(
                $this->catalogWorkersType,
                $this->catalogWorkersId ?? 0
            );

            $this->authorize('view', $catalogWorkersCatalog);
            $this->authorize('viewAny', Trabajador::class);
            $this->authorize('viewAny', HistorialTrabajador::class);

            $catalogWorkers = $this->catalogWorkersQuery()
                ->paginate(10, ['*'], 'catalogWorkersPage');
        }

        return view(
            'livewire.reclutamiento.inicio',
            [
                'trabajadores' => $trabajadores,

                'obrasCatalogo' => $obrasCatalogo,

                'obrasCount' =>
                    $this->section === 'catalogos'
                    && $canViewObras
                        ? Obra::query()->count()
                        : null,

                'departamentosCatalogo' => $departamentosCatalogo,

                'departamentosCount' =>
                    $this->section === 'catalogos'
                    && $canViewDepartamentos
                        ? Departamento::query()->count()
                        : null,

                'puestosCatalogo' => $puestosCatalogo,

                'puestosCount' =>
                    $this->section === 'catalogos'
                    && $canViewPuestos
                        ? Puesto::query()->count()
                        : null,

                'catalogWorkers' => $catalogWorkers,
                'catalogWorkersCatalog' => $catalogWorkersCatalog,

                'metricas' => [
                    'trabajadores' => Trabajador::query()->count(),
                    'obras' => Obra::query()->count(),
                    'departamentos' => Departamento::query()->count(),
                    'puestos' => Puesto::query()->count(),
                ],

                'trabajadoresRecientes' => Trabajador::query()
                    ->latest('created_at')
                    ->take(5)
                    ->get(),
            ]
        )->layout(
            'layouts.app',
            [
                'title' => 'Gerencia de Reclutamiento',
            ]
        );
    }

    private function authorizeCatalogos(): void
    {
        $user = auth()->user();

        $canAccess = false;

        foreach (
            [
                Obra::class,
                Departamento::class,
                Puesto::class,
            ] as $model
        ) {
            if (
                $user->can('viewAny', $model)
                || $user->can('create', $model)
            ) {
                $canAccess = true;

                break;
            }
        }

        abort_unless($canAccess, 403);
    }

    private function catalogAdminQuery(string $catalogType, string $status): Builder
    {
        abort_unless(in_array($status, ['activos', 'inactivos', 'todos'], true), 404);

        $table = $this->catalogTable($catalogType);
        $foreignKey = $this->catalogForeignKey($catalogType);

        $historyCount = HistorialTrabajador::withTrashed()
            ->selectRaw('COUNT(*)')
            ->whereColumn('historial_trabajadores.'.$foreignKey, $table.'.id');
        $uniqueWorkerCount = HistorialTrabajador::withTrashed()
            ->selectRaw('COUNT(DISTINCT historial_trabajadores.trabajador_id)')
            ->whereColumn('historial_trabajadores.'.$foreignKey, $table.'.id');
        $vacancyCount = Vacante::withTrashed()
            ->selectRaw('COUNT(*)')
            ->whereColumn('vacantes.'.$foreignKey, $table.'.id');

        $selects = [
            'trabajadores_count' => $uniqueWorkerCount,
            'historiales_count' => $historyCount,
            'vacantes_count' => $vacancyCount,
        ];

        if ($catalogType === 'obras') {
            $selects['equipos_electronicos_count'] = EquipoElectronico::withTrashed()
                ->selectRaw('COUNT(*)')
                ->whereColumn('equipos_electronicos.obra_id', 'obras.id');
        }

        return $this->catalogQuery($catalogType)
            ->addSelect($selects)
            ->when(
                $status === 'activos',
                fn (Builder $query): Builder => $query->where('activo', true)
            )
            ->when(
                $status === 'inactivos',
                fn (Builder $query): Builder => $query->where('activo', false)
            );
    }

    private function catalogWorkersQuery(): Builder
    {
        $foreignKey = $this->catalogForeignKey($this->catalogWorkersType);
        $catalogId = $this->catalogWorkersId;

        $query = match ($this->catalogWorkersStatus) {
            'vigentes' => $this->latestEffectiveHistoryQuery()
                ->vigente()
                ->where($foreignKey, $catalogId),
            'proximos' => $this->nearestUpcomingHistoryQuery()
                ->proximo()
                ->where($foreignKey, $catalogId),
            'inactivos' => $this->latestHistoryQuery()
                ->where($foreignKey, $catalogId)
                ->where(function (Builder $query): void {
                    $query->vencido()
                        ->orWhere(fn (Builder $query): Builder => $query->inactivo());
                }),
            'todos' => $this->latestHistoryQuery()
                ->whereHas(
                    'trabajador.historialLaboral',
                    fn (Builder $query): Builder => $query->where($foreignKey, $catalogId)
                ),
            default => abort(404),
        };

        return $query
            ->with(['trabajador', 'gerenciaTrabajador', 'gerencia', 'departamento', 'obra', 'puesto'])
            ->whereHas('trabajador', function (Builder $query): void {
                $search = trim($this->catalogWorkersSearch);

                if ($search === '') {
                    return;
                }

                $like = '%'.$search.'%';
                $query->where(function (Builder $query) use ($like): void {
                    $query->where('nt', 'like', $like)
                        ->orWhere('nombre', 'like', $like)
                        ->orWhere('apellido_paterno', 'like', $like)
                        ->orWhere('apellido_materno', 'like', $like)
                        ->orWhere('curp', 'like', $like);
                });
            })
            ->orderByDesc('fecha_inicio')
            ->orderByDesc('id');
    }

    private function latestHistoryQuery(): Builder
    {
        return HistorialTrabajador::query()
            ->whereNotExists(function (QueryBuilder $newer): void {
                $newer->selectRaw('1')
                    ->from('historial_trabajadores as newer')
                    ->whereNull('newer.deleted_at')
                    ->whereColumn('newer.trabajador_id', 'historial_trabajadores.trabajador_id')
                    ->where(function (QueryBuilder $dateComparison): void {
                        $dateComparison->whereColumn(
                            'newer.fecha_inicio',
                            '>',
                            'historial_trabajadores.fecha_inicio'
                        )->orWhere(function (QueryBuilder $tieBreaker): void {
                            $tieBreaker->whereColumn(
                                'newer.fecha_inicio',
                                '=',
                                'historial_trabajadores.fecha_inicio'
                            )->whereColumn('newer.id', '>', 'historial_trabajadores.id');
                        });
                    });
            });
    }

    private function latestEffectiveHistoryQuery(): Builder
    {
        $today = today()->toDateString();

        return HistorialTrabajador::query()
            ->whereDate('historial_trabajadores.fecha_inicio', '<=', $today)
            ->whereNotExists(function (QueryBuilder $newer) use ($today): void {
                $newer->selectRaw('1')
                    ->from('historial_trabajadores as newer')
                    ->whereNull('newer.deleted_at')
                    ->whereColumn('newer.trabajador_id', 'historial_trabajadores.trabajador_id')
                    ->whereDate('newer.fecha_inicio', '<=', $today)
                    ->where(function (QueryBuilder $dateComparison): void {
                        $dateComparison->whereColumn(
                            'newer.fecha_inicio',
                            '>',
                            'historial_trabajadores.fecha_inicio'
                        )->orWhere(function (QueryBuilder $tieBreaker): void {
                            $tieBreaker->whereColumn(
                                'newer.fecha_inicio',
                                '=',
                                'historial_trabajadores.fecha_inicio'
                            )->whereColumn('newer.id', '>', 'historial_trabajadores.id');
                        });
                    });
            });
    }

    private function nearestUpcomingHistoryQuery(): Builder
    {
        $today = today()->toDateString();

        return HistorialTrabajador::query()
            ->whereNotExists(function (QueryBuilder $earlier) use ($today): void {
                $earlier->selectRaw('1')
                    ->from('historial_trabajadores as earlier')
                    ->whereNull('earlier.deleted_at')
                    ->where('earlier.activo', true)
                    ->whereColumn('earlier.trabajador_id', 'historial_trabajadores.trabajador_id')
                    ->whereDate('earlier.fecha_inicio', '>', $today)
                    ->where(function (QueryBuilder $dateComparison): void {
                        $dateComparison->whereColumn(
                            'earlier.fecha_inicio',
                            '<',
                            'historial_trabajadores.fecha_inicio'
                        )->orWhere(function (QueryBuilder $tieBreaker): void {
                            $tieBreaker->whereColumn(
                                'earlier.fecha_inicio',
                                '=',
                                'historial_trabajadores.fecha_inicio'
                            )->whereColumn('earlier.id', '<', 'historial_trabajadores.id');
                        });
                    });
            });
    }

    private function findCatalog(string $catalogType, int $catalogId, bool $lock = false): Model
    {
        $query = $this->catalogQuery($catalogType);

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->findOrFail($catalogId);
    }

    private function catalogQuery(string $catalogType): Builder
    {
        return match ($catalogType) {
            'obras' => Obra::query(),
            'departamentos' => Departamento::query(),
            'puestos' => Puesto::query(),
            default => abort(404),
        };
    }

    private function catalogHasReferences(string $catalogType, Model $catalog): bool
    {
        return $catalog->historialesTrabajador()->withTrashed()->exists()
            || $catalog->vacantes()->withTrashed()->exists()
            || (
                $catalogType === 'obras'
                && $catalog->equiposElectronicos()->withTrashed()->exists()
            );
    }

    private function catalogTable(string $catalogType): string
    {
        return match ($catalogType) {
            'obras' => 'obras',
            'departamentos' => 'departamentos',
            'puestos' => 'puestos',
            default => abort(404),
        };
    }

    private function catalogForeignKey(string $catalogType): string
    {
        return match ($catalogType) {
            'obras' => 'obra_id',
            'departamentos' => 'departamento_id',
            'puestos' => 'puesto_id',
            default => abort(404),
        };
    }

    private function catalogPaginator(string $catalogType): string
    {
        return match ($catalogType) {
            'obras' => 'obrasCatalogPage',
            'departamentos' => 'departamentosCatalogPage',
            'puestos' => 'puestosCatalogPage',
            default => abort(404),
        };
    }
}