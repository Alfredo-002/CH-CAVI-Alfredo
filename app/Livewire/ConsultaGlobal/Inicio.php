<?php

namespace App\Livewire\ConsultaGlobal;

use App\Models\DatosEppTr;
use App\Models\Clinico;
use App\Models\Psicologia;
use App\Models\Incapacidad;
use App\Models\EquipoAsignado;
use App\Models\EquipoElectronico;
use App\Models\EquipoSeguridad;
use App\Models\EppAsignado;
use App\Models\Gerencia;
use App\Models\HistorialTrabajador;
use App\Models\InventarioEpp;
use App\Models\Obra;
use App\Models\Trabajador;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithPagination;

class Inicio extends Component
{
    use AuthorizesRequests;
    use WithPagination;

    private const SECTIONS = [
        'inicio' => 'Inicio',
        'trabajadores' => 'Trabajadores',
        'equipos' => 'Equipos electrónicos',
        'seguridad-epp' => 'Seguridad y EPP',
        'registros-gerencia' => 'Registros por gerencia',
    ];

    public string $section = 'inicio';
    public string $search = '';
    public string $workerStatusTab = 'activos';
    public string $eppTab = 'catalogo';
    public string $equipmentType = '';
    public string $equipmentStatus = '';
    public string $equipmentWork = '';
    public string $managementRecordTab = 'reclutamiento';
    public int $perPage = 10;

    public function mount(): void
    {
        $this->authorizeConsultaGlobal();
        $requestedSection = request()->query('seccion');
        if (is_string($requestedSection) && isset(self::SECTIONS[$requestedSection])) {
            $this->section = $requestedSection;
        }
        $this->authorizeSection($this->section);
    }

    public function openSection(string $section): void
    {
        abort_unless(isset(self::SECTIONS[$section]), 404);
        $this->authorizeSection($section);

        $this->section = $section;
        $this->search = '';
        if ($section === 'trabajadores') {
            $this->workerStatusTab = 'activos';
        }
        $this->resetPage();
    }

    public function setWorkerStatusTab(string $tab): void
    {
        abort_unless(in_array($tab, ['activos', 'inactivos'], true), 404);
        $this->authorizeSection('trabajadores');

        $this->workerStatusTab = $tab;
        $this->resetPage();
    }

    public function openEppTab(string $tab): void
    {
        abort_unless(in_array($tab, ['catalogo', 'inventario', 'asignaciones', 'tallas'], true), 404);
        $this->authorizeEppTab($tab);

        $this->section = 'seguridad-epp';
        $this->eppTab = $tab;
        $this->resetPage();
    }

    public function openManagementRecordTab(string $tab): void
    {
        abort_unless(in_array($tab, [
            'reclutamiento',
            'sistemas',
            'seguridad',
            'psicologia',
            'laboratorio',
            'nominas',
            'vacaciones',
        ], true), 404);

        $this->section = 'registros-gerencia';
        $this->managementRecordTab = $tab;
        $this->resetPage();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatedEquipmentType(): void
    {
        $this->resetPage();
    }

    public function updatedEquipmentStatus(): void
    {
        $this->resetPage();
    }

    public function updatedEquipmentWork(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $this->authorizeConsultaGlobal();
        $this->authorizeSection($this->section);
        $perPage = max(5, min($this->perPage, 50));

        $workers = null;
        if ($this->section === 'trabajadores') {
            $workerQuery = $this->searchWorkers(Trabajador::query())
                ->with([
                    'empresa',
                    'historialLaboral' => fn ($query) => $query
                        ->latestEffective()
                        ->with(['gerenciaTrabajador', 'departamento', 'puesto', 'obra']),
                ]);
            $effectiveAndActiveHistory = fn (Builder $history): Builder => $history
                ->latestEffective()
                ->vigente();

            $workerQuery = $this->workerStatusTab === 'activos'
                ? $workerQuery->whereHas('historialLaboral', $effectiveAndActiveHistory)
                : $workerQuery->whereDoesntHave('historialLaboral', $effectiveAndActiveHistory);

            $workers = $workerQuery
                ->orderBy('apellido_paterno')
                ->orderBy('nombre')
                ->paginate($perPage);
        }

        $equipment = $this->section === 'equipos'
            ? $this->searchEquipment(
                EquipoElectronico::query()->with([
                    'obra',
                    'asignaciones' => fn ($query) => $query
                        ->whereNull('fecha_baja')
                        ->with('trabajador'),
                    'incidenciaPatrimonialActual',
                ])
                ->when($this->equipmentType !== '', fn (Builder $query): Builder => $query->where('tipo_dispositivo', $this->equipmentType))
                ->when($this->equipmentStatus !== '', fn (Builder $query): Builder => $query->where('estatus', $this->equipmentStatus))
                ->when($this->equipmentWork !== '', fn (Builder $query): Builder => $query->where('obra_id', $this->equipmentWork))
            )->orderBy('tipo_dispositivo')->orderBy('marca')->paginate($perPage)
            : null;
        $equipmentPhotoUrls = $equipment?->getCollection()->mapWithKeys(
            fn (EquipoElectronico $item): array => [$item->id => $this->publicPhotoUrl($item->foto)],
        ) ?? collect();

        $epp = $this->eppRecords($perPage);
        $managementRecords = $this->section === 'registros-gerencia'
            ? $this->managementRecords($perPage)
            : null;

        return view('livewire.consulta-global.inicio', [
            'sections' => self::SECTIONS,
            'workers' => $workers,
            'equipment' => $equipment,
            'equipmentPhotoUrls' => $equipmentPhotoUrls,
            'equipmentTypes' => $this->section === 'equipos'
                ? EquipoElectronico::query()->distinct()->orderBy('tipo_dispositivo')->pluck('tipo_dispositivo')
                : collect(),
            'equipmentStatuses' => $this->section === 'equipos'
                ? EquipoElectronico::query()->distinct()->orderBy('estatus')->pluck('estatus')
                : collect(),
            'equipmentWorks' => $this->section === 'equipos'
                ? Obra::query()->whereHas('equiposElectronicos')->orderBy('nombre')->get(['id', 'nombre'])
                : collect(),
            'epp' => $epp,
            'dashboard' => $this->section === 'inicio' ? $this->dashboardMetrics() : [],
            'eppTab' => $this->eppTab,
            'managementRecords' => $managementRecords,
            'managementRecordTab' => $this->managementRecordTab,
        ])->layout('layouts.app', ['title' => 'Consulta Global | Capital Humano']);
    }

    private function dashboardMetrics(): array
    {
        $metrics = [
            'Trabajadores registrados' => Trabajador::query()->count(),
            'Trabajadores activos' => null,
            'Trabajadores dados de baja' => null,
            'Equipos electrónicos' => $this->canView(EquipoElectronico::class)
                ? EquipoElectronico::query()->count()
                : null,
            'Equipos asignados' => $this->canView(EquipoAsignado::class)
                ? EquipoAsignado::query()->whereNull('fecha_baja')->count()
                : null,
            'EPP registrado' => $this->canView(EquipoSeguridad::class)
                ? EquipoSeguridad::query()->count()
                : null,
            'Evaluaciones registradas' => $this->canView(Clinico::class) || $this->canView(Psicologia::class)
                ? Clinico::query()->count() + Psicologia::query()->count()
                : null,
            'Incapacidades' => $this->canView(Incapacidad::class)
                ? Incapacidad::query()->count()
                : null,
        ];

        if ($this->canViewStatus()) {
            $metrics['Trabajadores activos'] = HistorialTrabajador::query()
                ->latestEffective()->vigente()->count();
            $metrics['Trabajadores dados de baja'] = HistorialTrabajador::query()
                ->latestEffective()
                ->where(fn (Builder $query): Builder => $query->vencido()->orWhere(fn (Builder $inactive): Builder => $inactive->inactivo()))
                ->count();
        }

        return $metrics;
    }

    private function eppRecords(int $perPage)
    {
        if ($this->section !== 'seguridad-epp') {
            return [];
        }

        return match ($this->eppTab) {
            'catalogo' => $this->canView(EquipoSeguridad::class)
                ? EquipoSeguridad::query()
                    ->when($this->search !== '', fn (Builder $query): Builder => $query->where('tipo_epp', 'like', '%'.$this->search.'%'))
                    ->orderBy('tipo_epp')->paginate($perPage, ['*'], 'eppCatalogPage')
                : null,
            'inventario' => $this->canView(InventarioEpp::class)
                ? InventarioEpp::query()->with('equipoSeguridad')
                    ->when($this->search !== '', fn (Builder $query): Builder => $query->whereHas(
                        'equipoSeguridad',
                        fn (Builder $item): Builder => $item->where('tipo_epp', 'like', '%'.$this->search.'%'),
                    ))
                    ->orderBy('equipo_seguridad_id')->orderBy('talla')
                    ->paginate($perPage, ['*'], 'eppInventoryPage')
                : null,
            'asignaciones' => $this->canView(EppAsignado::class)
                ? EppAsignado::query()->with(['trabajador', 'equipoSeguridad', 'inventarioEpp'])
                    ->when($this->search !== '', fn (Builder $query): Builder => $query->whereHas(
                        'trabajador',
                        fn (Builder $worker): Builder => $this->searchWorkerName($worker),
                    ))
                    ->latest()->paginate($perPage, ['*'], 'eppAssignmentPage')
                : null,
            'tallas' => $this->canView(DatosEppTr::class)
                ? DatosEppTr::query()->with('trabajador')
                    ->when($this->search !== '', fn (Builder $query): Builder => $query->whereHas(
                        'trabajador',
                        fn (Builder $worker): Builder => $this->searchWorkerName($worker),
                    ))
                    ->latest()->paginate($perPage, ['*'], 'eppSizesPage')
                : null,
            default => null,
        };
    }

    private function managementRecords(int $perPage)
    {
        $model = match ($this->managementRecordTab) {
            'reclutamiento' => Trabajador::class,
            'sistemas' => EquipoElectronico::class,
            'seguridad' => EquipoSeguridad::class,
            'psicologia' => Psicologia::class,
            'laboratorio' => Clinico::class,
            'nominas' => HistorialTrabajador::class,
            'vacaciones' => \App\Models\Vacacion::class,
        };

        abort_unless(auth()->user()->can('viewAny', $model), 403);

        return match ($this->managementRecordTab) {
            'reclutamiento' => Trabajador::query()
                ->with(['historialLaboral' => fn ($query) => $query->latestEffective()->with(['gerenciaTrabajador', 'departamento', 'puesto', 'obra'])])
                ->orderBy('apellido_paterno')->orderBy('nombre')->paginate($perPage),
            'sistemas' => EquipoElectronico::query()->with(['obra'])->orderBy('tipo_dispositivo')->paginate($perPage),
            'seguridad' => EquipoSeguridad::query()->orderBy('tipo_epp')->paginate($perPage),
            'psicologia' => Psicologia::query()->with('trabajador')->latest('fecha_eval')->paginate($perPage),
            'laboratorio' => Clinico::query()->with('trabajador')->latest('fecha_evaluacion')->paginate($perPage),
            'nominas' => HistorialTrabajador::query()->with(['trabajador', 'departamento', 'puesto', 'obra', 'gerenciaTrabajador'])
                ->latest('fecha_inicio')->paginate($perPage),
            'vacaciones' => \App\Models\Vacacion::query()->with('trabajador')->latest('fecha_inicio')->paginate($perPage),
        };
    }

    private function searchWorkers(Builder $query): Builder
    {
        $search = trim($this->search);
        $term = '%'.$search.'%';

        return $query->when($search !== '', fn (Builder $workers): Builder => $workers->where(
            fn (Builder $worker): Builder => $worker
                ->where('nt', 'like', $term)
                ->orWhere('nombre', 'like', $term)
                ->orWhere('apellido_paterno', 'like', $term)
                ->orWhere('apellido_materno', 'like', $term)
                ->orWhere('curp', 'like', $term),
        ));
    }

    private function publicPhotoUrl(?string $path): ?string
    {
        if (! filled($path)) {
            return null;
        }

        $disk = Storage::disk('public');
        if (! $disk->exists($path)) {
            return null;
        }

        return asset('storage/'.$path);
    }

    private function searchEquipment(Builder $query): Builder
    {
        return $query->when($this->search !== '', function (Builder $equipment): void {
            $term = '%'.$this->search.'%';
            $equipment->where(function (Builder $query) use ($term): void {
                $query->where('marca', 'like', $term)
                    ->orWhere('modelo', 'like', $term)
                    ->orWhere('no_serie', 'like', $term)
                    ->orWhere('tipo_dispositivo', 'like', $term)
                    ->orWhereHas('obra', fn (Builder $obra): Builder => $obra->where('nombre', 'like', $term));
            });
        });
    }

    private function searchWorkerName(Builder $query): Builder
    {
        $term = '%'.$this->search.'%';

        return $query->where(function (Builder $worker) use ($term): void {
            $worker->where('nt', 'like', $term)
                ->orWhere('nombre', 'like', $term)
                ->orWhere('apellido_paterno', 'like', $term)
                ->orWhere('apellido_materno', 'like', $term);
        });
    }

    private function authorizeSection(string $section): void
    {
        match ($section) {
            'inicio' => $this->authorize('viewAny', Trabajador::class),
            'trabajadores' => $this->authorize('viewAny', Trabajador::class),
            'equipos' => $this->authorize('viewAny', EquipoElectronico::class),
            'seguridad-epp' => $this->authorizeEppTab($this->eppTab),
            'registros-gerencia' => $this->authorize('viewAny', Trabajador::class),
            default => abort(404),
        };
    }

    private function authorizeEppTab(string $tab): void
    {
        $models = match ($tab) {
            'catalogo' => [EquipoSeguridad::class],
            'inventario' => [EquipoSeguridad::class, InventarioEpp::class],
            'asignaciones' => [EppAsignado::class, Trabajador::class],
            'tallas' => [DatosEppTr::class, Trabajador::class],
            default => abort(404),
        };

        abort_unless(
            collect($models)->every(fn (string $model): bool => auth()->user()->can('viewAny', $model)),
            403,
        );
    }

    private function canView(string $model): bool
    {
        return auth()->user()->can('viewAny', $model);
    }

    private function canViewStatus(): bool
    {
        return auth()->user()->canAccess('estado_laboral', 'view');
    }

    private function authorizeConsultaGlobal(): void
    {
        $user = auth()->user();
        abort_unless(
            $user instanceof User
            && $user->gerencia?->nombre === Gerencia::CONSULTA_GLOBAL
            && $user->tipoUsuario?->nombre === User::TIPO_CONSULTA,
            403,
        );
    }
}
