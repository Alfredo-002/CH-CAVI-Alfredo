<?php

namespace App\Livewire\Nominas;

use App\Models\Contrato;
use App\Models\HistorialTrabajador;
use App\Models\Incapacidad;
use App\Models\Trabajador;
use App\Support\IncapacidadStatistics;
use Illuminate\Database\Eloquent\Builder;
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
    public string $search = '';
    public string $incapacitiesPeriod = '12-months';
    public int $perPage = 10;
    public ?int $editingIncapacityId = null;
    public bool $showIncapacityForm = false;

    #[Locked]
    public ?int $returnToExpedienteWorkerId = null;

    public array $incapacityForm = [
        'trabajador_id' => '',
        'tipo' => '',
        'fecha_inicio' => '',
        'fecha_termino' => '',
    ];

    public function mount(): void
    {
        $this->authorizeGerencia();

        if (request()->boolean('desde_expediente')) {
            $incapacityId = filter_var(request()->query('editar_incapacidad'), FILTER_VALIDATE_INT);
            $workerId = filter_var(request()->query('trabajador'), FILTER_VALIDATE_INT);
            $incapacity = Incapacidad::query()->findOrFail($incapacityId ?: 0);
            abort_unless($workerId && $incapacity->trabajador_id === $workerId, 404);

            $this->returnToExpedienteWorkerId = $workerId;
            $this->editIncapacity($incapacity->id);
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

    public function updatingIncapacitiesPeriod(): void
    {
        $this->resetPage('incapacityHistoryPage');
    }

    public function openSection(string $section): void
    {
        abort_unless(
            in_array($section, ['inicio', 'expedientes', 'bajas', 'incapacidades', 'historial-incapacidades', 'reportes'], true),
            404,
        );

        $this->authorizeSection($section);
        $this->section = $section;
        $this->showIncapacityForm = false;
        $this->editingIncapacityId = null;
        $this->resetListPages();
    }

    public function createIncapacity(): void
    {
        $this->authorize('create', Incapacidad::class);
        $this->authorize('viewAny', Trabajador::class);

        $this->section = 'incapacidades';
        $this->editingIncapacityId = null;
        $this->showIncapacityForm = true;
        $this->incapacityForm = [
            'trabajador_id' => '',
            'tipo' => '',
            'fecha_inicio' => '',
            'fecha_termino' => '',
        ];
        $this->resetValidation();
    }

    public function editIncapacity(int $incapacityId): void
    {
        $incapacity = Incapacidad::query()->findOrFail($incapacityId);
        $this->authorize('view', $incapacity);
        $this->authorize('update', $incapacity);
        $this->authorize('viewAny', Trabajador::class);

        $this->section = 'incapacidades';
        $this->editingIncapacityId = $incapacity->id;
        $this->showIncapacityForm = true;
        $this->incapacityForm = [
            'trabajador_id' => (string) $incapacity->trabajador_id,
            'tipo' => $incapacity->tipo,
            'fecha_inicio' => $incapacity->fecha_inicio->format('Y-m-d'),
            'fecha_termino' => $incapacity->fecha_termino->format('Y-m-d'),
        ];
        $this->resetValidation();
    }

    public function cancelIncapacityForm(): void
    {
        $this->showIncapacityForm = false;
        $this->editingIncapacityId = null;
        $this->resetValidation();
    }

    public function saveIncapacity(): void
    {
        $this->authorize('viewAny', Trabajador::class);

        if ($this->editingIncapacityId === null) {
            $this->authorize('create', Incapacidad::class);
            $incapacity = new Incapacidad;
        } else {
            $incapacity = Incapacidad::query()->findOrFail($this->editingIncapacityId);
            $this->authorize('update', $incapacity);
        }

        $validated = $this->validate([
            'incapacityForm.trabajador_id' => [
                'required',
                'integer',
                Rule::exists('trabajadors', 'id'),
            ],
            'incapacityForm.tipo' => ['required', 'string', 'max:50'],
            'incapacityForm.fecha_inicio' => ['required', 'date', 'before_or_equal:today'],
            'incapacityForm.fecha_termino' => [
                'required',
                'date',
                'after_or_equal:incapacityForm.fecha_inicio',
            ],
        ])['incapacityForm'];

        if ($this->returnToExpedienteWorkerId !== null) {
            abort_unless((int) $validated['trabajador_id'] === $this->returnToExpedienteWorkerId, 404);
        }

        $incapacity->fill($validated)->save();
        $this->showIncapacityForm = false;
        $this->editingIncapacityId = null;
        $this->resetListPages();
        session()->flash('status', 'Incapacidad guardada correctamente.');

        if ($this->returnToExpedienteWorkerId !== null) {
            redirect()->route('trabajadores.expediente', [
                'trabajador' => $this->returnToExpedienteWorkerId,
                'seccion' => 'incapacidades',
            ]);
        }
    }

    public function render()
    {
        $this->authorizeGerencia();
        $this->authorizeSection($this->section);

        $user = auth()->user();
        $canViewWorkers = $user->can('viewAny', Trabajador::class);
        $canViewHistory = $user->can('viewAny', HistorialTrabajador::class);
        $canViewIncapacities = $user->can('viewAny', Incapacidad::class);
        $canCreateIncapacity = $user->can('create', Incapacidad::class) && $canViewWorkers;
        $perPage = in_array($this->perPage, [10, 25, 50, 100], true)
            ? $this->perPage
            : 10;

        $workers = $this->section === 'expedientes'
            ? $this->searchHistory($this->activeHistoryQuery($canViewHistory))
                ->orderByDesc('fecha_inicio')
                ->orderByDesc('id')
                ->paginate($perPage, ['*'], 'workersPage')
            : null;

        $terminatedWorkers = $this->section === 'bajas'
            ? $this->searchHistory($this->terminatedHistoryQuery($canViewHistory))
                ->orderByDesc('fecha_fin')
                ->orderByDesc('fecha_inicio')
                ->orderByDesc('id')
                ->paginate($perPage, ['*'], 'terminatedPage')
            : null;

        $incapacities = $this->section === 'incapacidades' && $canViewIncapacities && $canViewWorkers
            ? $this->searchIncapacities(Incapacidad::query()->with('trabajador')->clasificable())
                ->orderByDesc('fecha_inicio')
                ->orderByDesc('id')
                ->paginate($perPage, ['*'], 'incapacitiesPage')
            : null;

        $incapacityHistory = $this->section === 'historial-incapacidades' && $canViewIncapacities && $canViewWorkers
            ? $this->searchIncapacityHistory(
                Incapacidad::query()->with('trabajador')->finalizada()
                    ->when(
                        $this->incapacitiesPeriod === '12-months',
                        fn (Builder $query): Builder => $query->whereDate('fecha_termino', '>=', today()->subMonths(12)->toDateString()),
                    ),
            )
                ->orderByDesc('fecha_termino')
                ->orderByDesc('fecha_inicio')
                ->orderByDesc('id')
                ->paginate($perPage, ['*'], 'incapacityHistoryPage')
            : null;

        return view('livewire.nominas.inicio', [
            'activeCount' => $canViewWorkers ? $this->activeHistoryQuery(false)->count() : null,
            'terminatedCount' => $canViewWorkers ? $this->terminatedHistoryQuery(false)->count() : null,
            'currentIncapacityCount' => $canViewIncapacities
                ? Incapacidad::query()->vigente()->count()
                : null,
            'finalizedIncapacityCount' => $canViewIncapacities
                ? Incapacidad::query()->finalizada()->count()
                : null,
            'incapacityStatistics' => $canViewIncapacities
                ? IncapacidadStatistics::ultimosDoceMeses()
                : null,
            'recentHires' => $canViewWorkers
                ? $this->activeHistoryQuery(false)->orderByDesc('fecha_inicio')->orderByDesc('id')->limit(5)->get()
                : collect(),
            'recentTerminations' => $canViewWorkers
                ? $this->terminatedHistoryQuery(false)->orderByDesc('fecha_fin')->orderByDesc('id')->limit(5)->get()
                : collect(),
            'workers' => $workers,
            'terminatedWorkers' => $terminatedWorkers,
            'incapacities' => $incapacities,
            'incapacityHistory' => $incapacityHistory,
            'incapacityWorkers' => $this->showIncapacityForm && $canViewWorkers
                ? Trabajador::query()
                    ->select(['id', 'nt', 'nombre', 'apellido_paterno', 'apellido_materno'])
                    ->orderBy('apellido_paterno')
                    ->orderBy('nombre')
                    ->get()
                : collect(),
            'canViewWorkers' => $canViewWorkers,
            'canViewHistory' => $canViewHistory,
            'canViewIncapacities' => $canViewIncapacities,
            'canCreateIncapacity' => $canCreateIncapacity,
        ])->layout('layouts.app', [
            'title' => 'Nóminas | Capital Humano',
        ]);
    }

    private function activeHistoryQuery(bool $includeSalary): Builder
    {
        return $this->latestEffectiveHistoryQuery($includeSalary)
            ->vigente();
    }

    private function terminatedHistoryQuery(bool $includeSalary): Builder
    {
        return $this->latestEffectiveHistoryQuery($includeSalary)
            ->where(function (Builder $query): void {
                $query->vencido()
                    ->orWhere(fn (Builder $query): Builder => $query->inactivo());
            });
    }

    private function latestEffectiveHistoryQuery(bool $includeSalary): Builder
    {
        $columns = [
            'historial_trabajadores.id',
            'historial_trabajadores.trabajador_id',
            'historial_trabajadores.obra_id',
            'historial_trabajadores.puesto_id',
            'historial_trabajadores.fecha_inicio',
            'historial_trabajadores.fecha_fin',
            'historial_trabajadores.activo',
        ];

        if ($includeSalary) {
            $columns[] = 'historial_trabajadores.salario_diario';
        }

        $today = today()->toDateString();

        return HistorialTrabajador::query()
            ->select($columns)
            ->with(['trabajador', 'obra', 'puesto'])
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

    private function searchHistory(Builder $query): Builder
    {
        if (trim($this->search) === '') {
            return $query;
        }

        $term = '%'.trim($this->search).'%';

        return $query->where(function (Builder $searchQuery) use ($term): void {
            $searchQuery->whereHas('trabajador', function (Builder $workerQuery) use ($term): void {
                $workerQuery->where('nombre', 'like', $term)
                    ->orWhere('apellido_paterno', 'like', $term)
                    ->orWhere('apellido_materno', 'like', $term)
                    ->orWhere('nt', 'like', $term)
                    ->orWhere('nss', 'like', $term)
                    ->orWhere('curp', 'like', $term);
            })->orWhereHas('obra', function (Builder $obraQuery) use ($term): void {
                $obraQuery->where('nombre', 'like', $term);
            })->orWhereHas('puesto', function (Builder $puestoQuery) use ($term): void {
                $puestoQuery->where('nombre', 'like', $term);
            });
        });
    }

    private function searchIncapacities(Builder $query): Builder
    {
        if (trim($this->search) === '') {
            return $query;
        }

        $term = '%'.trim($this->search).'%';

        return $query->where(function (Builder $searchQuery) use ($term): void {
            $searchQuery->where('tipo', 'like', $term)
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

    private function searchIncapacityHistory(Builder $query): Builder
    {
        if (trim($this->search) === '') {
            return $query;
        }

        $term = '%'.trim($this->search).'%';

        return $query->whereHas('trabajador', function (Builder $workerQuery) use ($term): void {
            $workerQuery->where('nt', 'like', $term)
                ->orWhere('nombre', 'like', $term)
                ->orWhere('apellido_paterno', 'like', $term)
                ->orWhere('apellido_materno', 'like', $term)
                ->orWhere('curp', 'like', $term);
        });
    }

    private function authorizeSection(string $section): void
    {
        if ($section === 'reportes') {
            $user = auth()->user();
            $canViewWorkers = $user->can('viewAny', Trabajador::class);
            $canViewAnyReport = (
                $canViewWorkers
                && $user->can('viewAny', HistorialTrabajador::class)
            ) || (
                $canViewWorkers
                && $user->can('viewAny', Incapacidad::class)
            );

            abort_unless($canViewAnyReport, 403);

            return;
        }

        if (in_array($section, ['incapacidades', 'historial-incapacidades'], true)) {
            $this->authorize('viewAny', Incapacidad::class);
            $this->authorize('viewAny', Trabajador::class);

            return;
        }

        match ($section) {
            'expedientes', 'bajas' => $this->authorize('viewAny', Trabajador::class),
            default => null,
        };
    }

    private function authorizeGerencia(): void
    {
        abort_unless(auth()->check(), 401);
        abort_unless(
            auth()->user()->gerencia?->nombre === 'Nóminas',
            403,
            'No tienes acceso al módulo de Nóminas.',
        );
    }

    private function resetListPages(): void
    {
        $this->resetPage('workersPage');
        $this->resetPage('terminatedPage');
        $this->resetPage('incapacitiesPage');
        $this->resetPage('incapacityHistoryPage');
    }
}
