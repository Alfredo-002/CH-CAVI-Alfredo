<?php

namespace App\Livewire\Seguridad;

use App\Actions\AssignEppToWorker;
use App\Models\DatosEppTr;
use App\Models\EquipoSeguridad;
use App\Models\EppAsignado;
use App\Models\HistorialTrabajador;
use App\Models\InventarioEpp;
use App\Models\Trabajador;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\DB;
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
    public string $workerSearch = '';
    public string $sizeWorkerSearch = '';
    public string $eppTab = 'asignaciones';
    public ?int $assignmentWorkerId = null;
    public ?int $assignmentEquipmentId = null;
    public ?int $assignmentInventoryId = null;
    public ?int $editingAssignmentId = null;
    public ?int $editingEquipmentId = null;
    public ?int $editingInventoryId = null;
    public ?int $sizeWorkerId = null;
    public bool $showCatalogForm = false;
    public bool $showInventoryForm = false;
    public int $perPage = 10;

    #[Locked]
    public ?int $returnToExpedienteWorkerId = null;

    public array $catalogForm = [
        'tipo_epp' => '',
        'talla_zapatos' => '',
        'talla_overol' => '',
        'talla_camisa' => '',
        'talla_pantalon' => '',
        'talla_chaleco' => '',
        'fecha' => '',
        'talla_requerida' => '',
    ];

    public array $inventoryForm = [
        'equipo_seguridad_id' => '',
        'talla' => '',
        'existencia' => '',
    ];

    public array $sizeForm = [
        'talla_zapatos' => '',
        'talla_overol' => '',
        'talla_camisa' => '',
        'talla_pantalon' => '',
        'talla_chaleco' => '',
        'talla_guantes' => '',
    ];

    public function mount(): void
    {
        $this->authorizeGerencia();

        if (request()->boolean('desde_expediente')) {
            $workerId = filter_var(request()->query('editar_tallas'), FILTER_VALIDATE_INT);
            $worker = Trabajador::query()->findOrFail($workerId ?: 0);
            $this->authorize('view', $worker);
            abort_unless($worker->datosEppTr, 404);
            $this->authorize('update', $worker->datosEppTr);

            $this->returnToExpedienteWorkerId = $worker->id;
            $this->selectSizeWorker($worker->id);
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

    public function updatingWorkerSearch(): void
    {
        $this->resetPage('eligibleWorkersPage');
    }

    public function updatingSizeWorkerSearch(): void
    {
        $this->resetPage('sizeWorkersPage');
    }

    public function openSection(string $section): void
    {
        abort_unless(
            in_array($section, ['inicio', 'activos', 'bajas', 'epp', 'reportes'], true),
            404,
        );

        if ($section === 'epp') {
            $this->eppTab = $this->defaultEppTab();
            $this->editingAssignmentId = null;
        }

        $this->authorizeSection($section);
        $this->section = $section;
        $this->resetListPages();
    }

    public function openEppTab(string $tab): void
    {
        abort_unless(in_array($tab, ['catalogo', 'inventario', 'tallas', 'asignar', 'asignaciones'], true), 404);

        $this->eppTab = $tab;
        $this->section = 'epp';
        $this->authorizeSection('epp');
    }

    public function beginAssignment(): void
    {
        $this->authorize('create', EppAsignado::class);
        $this->authorizeAssignmentLookups();

        $this->assignmentWorkerId = null;
        $this->assignmentEquipmentId = null;
        $this->assignmentInventoryId = null;
        $this->editingAssignmentId = null;
        $this->workerSearch = '';
        $this->section = 'epp';
        $this->eppTab = 'asignar';
        $this->resetValidation();
    }

    public function updatedAssignmentEquipmentId(?int $equipmentId): void
    {
        $this->assignmentInventoryId = null;

        if ($equipmentId === null || $this->assignmentWorkerId === null) {
            return;
        }

        $this->setSuggestedInventory($equipmentId);
    }

    public function selectAssignmentWorker(int $workerId): void
    {
        $this->authorizeAssignmentMutation();
        $this->authorizeAssignmentLookups();

        if (! $this->activeHistoryQuery()->where('trabajador_id', $workerId)->exists()) {
            throw ValidationException::withMessages([
                'assignmentWorkerId' => 'Solo se puede asignar EPP a trabajadores con historial laboral vigente.',
            ]);
        }

        $this->assignmentWorkerId = $workerId;
        $this->resetValidation('assignmentWorkerId');

        if ($this->assignmentEquipmentId !== null) {
            $this->setSuggestedInventory($this->assignmentEquipmentId);
        }
    }

    public function beginCatalogEntry(): void
    {
        $this->authorize('create', EquipoSeguridad::class);

        $this->section = 'epp';
        $this->eppTab = 'catalogo';
        $this->editingEquipmentId = null;
        $this->showCatalogForm = true;
        $this->catalogForm = $this->emptyCatalogForm();
        $this->catalogForm['fecha'] = today()->toDateString();
        $this->resetValidation();
    }

    public function editCatalogEntry(int $equipmentId): void
    {
        $equipment = EquipoSeguridad::query()->findOrFail($equipmentId);
        $this->authorize('update', $equipment);

        $this->section = 'epp';
        $this->eppTab = 'catalogo';
        $this->editingEquipmentId = $equipment->id;
        $this->showCatalogForm = true;
        $this->catalogForm = array_merge(
            $this->emptyCatalogForm(),
            $equipment->only([
                'tipo_epp',
                'talla_zapatos',
                'talla_overol',
                'talla_camisa',
                'talla_pantalon',
                'talla_chaleco',
                'talla_requerida',
            ]),
            ['fecha' => $equipment->fecha?->format('Y-m-d') ?? ''],
        );
        $this->resetValidation();
    }

    public function saveCatalogEntry(): void
    {
        $equipment = $this->editingEquipmentId
            ? EquipoSeguridad::query()->findOrFail($this->editingEquipmentId)
            : null;
        $this->authorize($equipment ? 'update' : 'create', $equipment ?? EquipoSeguridad::class);

        $validated = $this->validate([
            'catalogForm.tipo_epp' => ['required', 'string', 'max:25'],
            'catalogForm.talla_zapatos' => ['required', 'string', 'max:5'],
            'catalogForm.talla_overol' => ['required', 'string', 'max:5'],
            'catalogForm.talla_camisa' => ['required', 'string', 'max:5'],
            'catalogForm.talla_pantalon' => ['required', 'string', 'max:5'],
            'catalogForm.talla_chaleco' => ['required', 'string', 'max:5'],
            'catalogForm.fecha' => ['required', 'date'],
            'catalogForm.talla_requerida' => [
                'required',
                Rule::in(['ninguna', 'zapatos', 'overol', 'camisa', 'pantalon', 'chaleco', 'guantes']),
            ],
        ])['catalogForm'];

        DB::transaction(function () use ($equipment, $validated): void {
            if ($equipment) {
                $lockedEquipment = EquipoSeguridad::query()
                    ->lockForUpdate()
                    ->findOrFail($equipment->id);

                if (
                    (
                        $lockedEquipment->inventarios()->exists()
                        || $lockedEquipment->asignaciones()->exists()
                    )
                    && $lockedEquipment->talla_requerida !== $validated['talla_requerida']
                ) {
                    throw ValidationException::withMessages([
                        'catalogForm.talla_requerida' => 'No se puede cambiar el tipo de talla mientras existan entregas o variantes de inventario.',
                    ]);
                }

                if (
                    $lockedEquipment->asignaciones()->exists()
                    && $lockedEquipment->tipo_epp !== $validated['tipo_epp']
                ) {
                    throw ValidationException::withMessages([
                        'catalogForm.tipo_epp' => 'No se puede cambiar el nombre de un EPP con entregas históricas.',
                    ]);
                }

                $lockedEquipment->update($validated);

                return;
            }

            EquipoSeguridad::query()->create($validated);
        });

        $this->editingEquipmentId = null;
        $this->showCatalogForm = false;
        $this->catalogForm = $this->emptyCatalogForm();
        $this->resetPage('equipmentCatalogPage');
        session()->flash('status', 'Catálogo EPP guardado.');
    }

    public function cancelCatalogEntry(): void
    {
        $this->showCatalogForm = false;
        $this->editingEquipmentId = null;
        $this->catalogForm = $this->emptyCatalogForm();
        $this->resetValidation();
    }

    public function deleteEquipment(int $equipmentId): void
    {
        $result = DB::transaction(function () use ($equipmentId): string {
            $equipment = EquipoSeguridad::query()
                ->lockForUpdate()
                ->findOrFail($equipmentId);
            $this->authorize('delete', $equipment);

            if ($equipment->inventarios()->exists()) {
                return 'inventory';
            }

            if ($equipment->asignaciones()->exists()) {
                return 'assignments';
            }

            $equipment->delete();

            return 'deleted';
        });

        if ($result !== 'deleted') {
            $message = $result === 'inventory'
                ? 'No se puede eliminar este EPP porque tiene inventario registrado.'
                : 'No se puede eliminar este EPP porque forma parte del historial de asignaciones.';
            session()->flash('error', $message);

            return;
        }

        if ($this->editingEquipmentId === $equipmentId) {
            $this->cancelCatalogEntry();
        }

        $this->resetPage('equipmentCatalogPage');
        session()->flash('status', 'EPP eliminado correctamente.');
    }

    public function deleteInventory(int $inventoryId): void
    {
        $deleted = DB::transaction(function () use ($inventoryId): bool {
            $inventory = InventarioEpp::query()
                ->lockForUpdate()
                ->findOrFail($inventoryId);
            $this->authorize('delete', $inventory);

            if ($inventory->asignaciones()->exists()) {
                return false;
            }

            $inventory->delete();

            return true;
        });

        if (! $deleted) {
            session()->flash(
                'error',
                'No se puede eliminar esta variante porque tiene asignaciones registradas.',
            );

            return;
        }

        if ($this->editingInventoryId === $inventoryId) {
            $this->cancelInventoryRecord();
        }

        $this->resetPage('inventoryPage');
        session()->flash('status', 'Registro de inventario eliminado correctamente.');
    }

    public function beginInventoryRecord(): void
    {
        $this->authorize('create', InventarioEpp::class);
        $this->authorize('viewAny', EquipoSeguridad::class);

        $this->section = 'epp';
        $this->eppTab = 'inventario';
        $this->editingInventoryId = null;
        $this->showInventoryForm = true;
        $this->inventoryForm = [
            'equipo_seguridad_id' => '',
            'talla' => '',
            'existencia' => '0',
        ];
        $this->resetValidation();
    }

    public function editInventoryRecord(int $inventoryId): void
    {
        $inventory = InventarioEpp::query()->findOrFail($inventoryId);
        $this->authorize('update', $inventory);

        $this->section = 'epp';
        $this->eppTab = 'inventario';
        $this->editingInventoryId = $inventory->id;
        $this->showInventoryForm = true;
        $this->inventoryForm = [
            'equipo_seguridad_id' => (string) $inventory->equipo_seguridad_id,
            'talla' => $inventory->talla ?? '',
            'existencia' => (string) $inventory->existencia,
        ];
        $this->resetValidation();
    }

    public function saveInventoryRecord(): void
    {
        $inventory = $this->editingInventoryId
            ? InventarioEpp::query()->findOrFail($this->editingInventoryId)
            : null;
        $this->authorize($inventory ? 'update' : 'create', $inventory ?? InventarioEpp::class);
        $this->authorize('viewAny', EquipoSeguridad::class);

        $validated = $this->validate([
            'inventoryForm.equipo_seguridad_id' => ['required', 'integer', 'exists:equipos_seguridad,id'],
            'inventoryForm.talla' => ['nullable', 'string', 'max:5'],
            'inventoryForm.existencia' => ['required', 'integer', 'min:0'],
        ])['inventoryForm'];

        DB::transaction(function () use ($validated, $inventory): void {
            $equipment = EquipoSeguridad::query()
                ->lockForUpdate()
                ->findOrFail($validated['equipo_seguridad_id']);

            if (! $equipment->activo || ! in_array($equipment->talla_requerida, [
                'ninguna',
                'zapatos',
                'overol',
                'camisa',
                'pantalon',
                'chaleco',
                'guantes',
            ], true)) {
                throw ValidationException::withMessages([
                    'inventoryForm.equipo_seguridad_id' => 'Selecciona un EPP activo con tipo de talla configurado.',
                ]);
            }

            $requiresSize = $equipment->talla_requerida !== 'ninguna';
            $size = filled($validated['talla']) ? $validated['talla'] : null;

            if ($requiresSize !== ($size !== null)) {
                throw ValidationException::withMessages([
                    'inventoryForm.talla' => $requiresSize
                        ? 'Este EPP requiere una talla.'
                        : 'Este EPP no utiliza talla.',
                ]);
            }

            if ($inventory) {
                $lockedInventory = InventarioEpp::query()
                    ->where('equipo_seguridad_id', $equipment->id)
                    ->lockForUpdate()
                    ->findOrFail($inventory->id);
                $lockedInventory->update(['existencia' => $validated['existencia']]);

                return;
            }

            $duplicate = InventarioEpp::query()
                ->where('equipo_seguridad_id', $equipment->id)
                ->when(
                    $size === null,
                    fn (Builder $query): Builder => $query->whereNull('talla'),
                    fn (Builder $query): Builder => $query->where('talla', $size),
                )
                ->exists();

            if ($duplicate) {
                throw ValidationException::withMessages([
                    'inventoryForm.talla' => 'Ya existe una variante de inventario para este EPP y talla.',
                ]);
            }

            InventarioEpp::query()->create([
                'equipo_seguridad_id' => $equipment->id,
                'talla' => $size,
                'existencia' => $validated['existencia'],
            ]);
        });

        $this->editingInventoryId = null;
        $this->showInventoryForm = false;
        $this->inventoryForm = [
            'equipo_seguridad_id' => '',
            'talla' => '',
            'existencia' => '',
        ];
        $this->resetPage('inventoryPage');
        session()->flash('status', 'Existencia EPP guardada.');
    }

    public function cancelInventoryRecord(): void
    {
        $this->showInventoryForm = false;
        $this->editingInventoryId = null;
        $this->inventoryForm = [
            'equipo_seguridad_id' => '',
            'talla' => '',
            'existencia' => '',
        ];
        $this->resetValidation();
    }

    public function selectSizeWorker(int $workerId): void
    {
        $this->authorize('viewAny', Trabajador::class);
        $worker = Trabajador::query()->findOrFail($workerId);
        $this->authorize('view', $worker);

        $profile = $worker->datosEppTr;
        $this->authorize($profile ? 'update' : 'create', $profile ?? DatosEppTr::class);

        $this->sizeWorkerId = $worker->id;
        $this->sizeForm = array_merge($this->emptySizeForm(), $profile?->only(array_keys($this->emptySizeForm())) ?? []);
        $this->section = 'epp';
        $this->eppTab = 'tallas';
        $this->resetValidation();
    }

    public function saveWorkerSizes(): void
    {
        $worker = Trabajador::query()
            ->with('datosEppTr')
            ->findOrFail($this->sizeWorkerId);
        $this->authorize('view', $worker);

        $profile = $worker->datosEppTr;
        $this->authorize($profile ? 'update' : 'create', $profile ?? DatosEppTr::class);

        $validated = $this->validate([
            'sizeForm.talla_zapatos' => ['nullable', 'string', 'max:5'],
            'sizeForm.talla_overol' => ['nullable', 'string', 'max:5'],
            'sizeForm.talla_camisa' => ['nullable', 'string', 'max:5'],
            'sizeForm.talla_pantalon' => ['nullable', 'string', 'max:5'],
            'sizeForm.talla_chaleco' => ['nullable', 'string', 'max:5'],
            'sizeForm.talla_guantes' => ['nullable', 'string', 'max:5'],
        ])['sizeForm'];

        $worker->datosEppTr()->updateOrCreate([], $validated);
        $this->resetPage('sizeWorkersPage');
        session()->flash('status', 'Tallas del trabajador guardadas.');

        if ($this->returnToExpedienteWorkerId !== null) {
            redirect()->route('trabajadores.expediente', [
                'trabajador' => $this->returnToExpedienteWorkerId,
                'seccion' => 'epp-asignado',
            ]);
        }
    }

    public function editAssignment(int $assignmentId): void
    {
        $assignment = EppAsignado::query()
            ->with('trabajador')
            ->findOrFail($assignmentId);

        $this->authorize('update', $assignment);
        $this->authorizeAssignmentLookups();

        $this->editingAssignmentId = $assignment->id;
        $this->assignmentEquipmentId = $assignment->equipo_epp_id;
        $this->assignmentWorkerId = $this->activeHistoryQuery()
            ->where('trabajador_id', $assignment->trabajador_id)
            ->value('trabajador_id');
        $this->workerSearch = $assignment->trabajador?->nt ?? '';
        $this->section = 'epp';
        $this->eppTab = 'asignar';
        $this->resetValidation();
    }

    public function saveAssignment(): void
    {
        $this->authorize('create', EppAsignado::class);
        $this->authorizeAssignmentLookups();

        $validated = $this->validate([
            'assignmentWorkerId' => ['required', 'integer', 'exists:trabajadors,id'],
            'assignmentEquipmentId' => ['required', 'integer', 'exists:equipos_seguridad,id'],
            'assignmentInventoryId' => ['required', 'integer', 'exists:inventario_epps,id'],
        ]);

        app(AssignEppToWorker::class)->execute(
            $validated['assignmentWorkerId'],
            $validated['assignmentEquipmentId'],
            $validated['assignmentInventoryId'],
        );

        $this->assignmentWorkerId = null;
        $this->assignmentEquipmentId = null;
        $this->assignmentInventoryId = null;
        $this->editingAssignmentId = null;
        $this->workerSearch = '';
        $this->eppTab = 'asignaciones';
        $this->resetPage('eppAssignmentsPage');
        session()->flash('status', 'Entrega EPP registrada.');
    }

    public function deleteAssignment(int $assignmentId): void
    {
        $assignment = EppAsignado::query()->findOrFail($assignmentId);
        $this->authorize('delete', $assignment);
        $assignment->delete();

        if ($this->editingAssignmentId === $assignment->id) {
            $this->assignmentWorkerId = null;
            $this->assignmentEquipmentId = null;
            $this->editingAssignmentId = null;
        }

        $this->resetPage('eppAssignmentsPage');
        session()->flash('status', 'Asignación EPP eliminada.');
    }

    public function render()
    {
        $this->authorizeGerencia();
        $this->authorizeSection($this->section);

        $user = auth()->user();
        $canViewWorkers = $user->can('viewAny', Trabajador::class);
        $canViewEppAssignments = $user->can('viewAny', EppAsignado::class);
        $canViewEquipmentCatalog = $user->can('viewAny', EquipoSeguridad::class);
        $canCreateEquipment = $user->can('create', EquipoSeguridad::class);
        $canUpdateEquipment = $user->can('update', new EquipoSeguridad());
        $canDeleteEquipment = $user->can('delete', new EquipoSeguridad());
        $canViewInventory = $user->can('viewAny', InventarioEpp::class);
        $canManageInventory = $user->can('create', InventarioEpp::class)
            || $user->can('update', new InventarioEpp());
        $canViewWorkerSizes = $user->can('viewAny', DatosEppTr::class)
            && $canViewWorkers;
        $canManageWorkerSizes = $user->can('create', DatosEppTr::class)
            || $user->can('update', new DatosEppTr());
        $canCreateEppAssignment = $user->can('create', EppAsignado::class);
        $canUpdateEppAssignments = $user->can('update', new EppAsignado());
        $perPage = in_array($this->perPage, [10, 25, 50, 100], true)
            ? $this->perPage
            : 10;
        $tallaLabels = [
            'ninguna' => 'Sin talla',
            'zapatos' => 'Calzado',
            'overol' => 'Overol',
            'camisa' => 'Camisa',
            'pantalon' => 'Pantalón',
            'chaleco' => 'Chaleco',
            'guantes' => 'Guantes',
        ];

        $activeWorkers = $this->section === 'activos'
            ? $this->searchHistory($this->activeHistoryQuery())
                ->orderByDesc('fecha_inicio')
                ->orderByDesc('id')
                ->paginate($perPage, ['*'], 'activePage')
            : null;

        $terminatedWorkers = $this->section === 'bajas'
            ? $this->searchHistory($this->terminatedHistoryQuery())
                ->orderByDesc('fecha_fin')
                ->orderByDesc('fecha_inicio')
                ->orderByDesc('id')
                ->paginate($perPage, ['*'], 'terminatedPage')
            : null;

        $eppAssignments = null;
        if ($this->section === 'epp' && $this->eppTab === 'asignaciones' && $canViewEppAssignments) {
            $assignmentQuery = $this->searchEppAssignments(
                EppAsignado::query()->with(['trabajador', 'equipoSeguridad', 'inventarioEpp']),
                $canViewWorkers,
            );

            if ($canViewWorkers) {
                $assignmentQuery->with([
                    'trabajador.historialLaboral' => fn ($query) => $query
                        ->latestEffective()
                        ->vigente()
                        ->with(['puesto', 'departamento', 'obra', 'gerencia'])
                        ->orderByDesc('fecha_inicio')
                        ->orderByDesc('id'),
                ]);
            }

            $eppAssignments = $assignmentQuery
                ->latest('id')
                ->paginate($perPage, ['*'], 'eppAssignmentsPage');
        }

        $equipmentCatalog = $this->section === 'epp' && $this->eppTab === 'catalogo' && $canViewEquipmentCatalog
            ? EquipoSeguridad::query()
                ->withCount(['asignaciones', 'inventarios'])
                ->withSum('inventarios', 'existencia')
                ->latest('id')
                ->paginate($perPage, ['*'], 'equipmentCatalogPage')
            : null;

        $inventoryEquipmentOptions = $this->section === 'epp'
            && $this->eppTab === 'inventario'
            && $canViewEquipmentCatalog
            && $canManageInventory
            ? EquipoSeguridad::query()
                ->where('activo', true)
                ->whereNotNull('talla_requerida')
                ->orderBy('tipo_epp')
                ->get()
            : collect();

        $inventoryRecords = $this->section === 'epp'
            && $this->eppTab === 'inventario'
            && $canViewInventory
            ? InventarioEpp::query()
                ->with('equipoSeguridad')
                ->latest('id')
                ->paginate($perPage, ['*'], 'inventoryPage')
            : null;

        $sizeWorkers = $this->section === 'epp'
            && $this->eppTab === 'tallas'
            && $canViewWorkerSizes
            ? $this->searchWorkers(Trabajador::query()->with('datosEppTr'))
                ->orderBy('apellido_paterno')
                ->orderBy('nombre')
                ->paginate($perPage, ['*'], 'sizeWorkersPage')
            : null;

        $canUseAssignmentForm = $canCreateEppAssignment;
        $eligibleWorkers = $this->section === 'epp'
            && $this->eppTab === 'asignar'
            && $canViewWorkers
            && $canUseAssignmentForm
            ? $this->searchHistory(
                $this->activeHistoryQuery()->with(['departamento', 'gerencia']),
                $this->workerSearch,
            )->orderByDesc('fecha_inicio')->orderByDesc('id')->limit(8)->get()
            : collect();

        $equipmentOptions = $this->section === 'epp'
            && $this->eppTab === 'asignar'
            && $canViewEquipmentCatalog
            && $canUseAssignmentForm
            ? EquipoSeguridad::query()
                ->where('activo', true)
                ->whereNotNull('talla_requerida')
                ->with(['inventarios' => fn ($query) => $query->where('existencia', '>', 0)->orderBy('talla')])
                ->orderBy('tipo_epp')
                ->get()
            : collect();

        $selectedEquipment = $this->section === 'epp'
            && $this->eppTab === 'asignar'
            && $canViewEquipmentCatalog
            ? $equipmentOptions->firstWhere('id', $this->assignmentEquipmentId)
            : null;
        $selectedWorkerHistory = $this->section === 'epp'
            && $this->eppTab === 'asignar'
            && $canViewWorkers
            && $canUseAssignmentForm
            && $this->assignmentWorkerId
            ? $this->activeHistoryQuery()
                ->with([
                    'trabajador.datosEppTr',
                    'puesto',
                    'departamento',
                    'gerencia',
                    'obra',
                ])
                ->where('trabajador_id', $this->assignmentWorkerId)
                ->first()
            : null;
        $selectedInventory = $selectedEquipment?->inventarios
            ->firstWhere('id', $this->assignmentInventoryId);
        $suggestedSize = $this->suggestedWorkerSize(
            $selectedWorkerHistory?->trabajador?->datosEppTr,
            $selectedEquipment?->talla_requerida,
        );

        return view('livewire.seguridad.inicio', [
            'activeWorkers' => $activeWorkers,
            'terminatedWorkers' => $terminatedWorkers,
            'recentHires' => $canViewWorkers
                ? $this->activeHistoryQuery()->orderByDesc('fecha_inicio')->orderByDesc('id')->limit(5)->get()
                : collect(),
            'recentTerminations' => $canViewWorkers
                ? $this->terminatedHistoryQuery()->orderByDesc('fecha_fin')->orderByDesc('id')->limit(5)->get()
                : collect(),
            'activeCount' => $canViewWorkers ? $this->activeHistoryQuery()->count() : null,
            'terminatedCount' => $canViewWorkers ? $this->terminatedHistoryQuery()->count() : null,
            'eppAssignmentCount' => $canViewEppAssignments ? EppAsignado::query()->count() : null,
            'canViewWorkers' => $canViewWorkers,
            'canViewEppAssignments' => $canViewEppAssignments,
            'canViewEquipmentCatalog' => $canViewEquipmentCatalog,
            'canCreateEquipment' => $canCreateEquipment,
            'canUpdateEquipment' => $canUpdateEquipment,
            'canDeleteEquipment' => $canDeleteEquipment,
            'canViewInventory' => $canViewInventory,
            'canManageInventory' => $canManageInventory,
            'canViewWorkerSizes' => $canViewWorkerSizes,
            'canManageWorkerSizes' => $canManageWorkerSizes,
            'canCreateEppAssignment' => $canCreateEppAssignment,
            'canUpdateEppAssignments' => $canUpdateEppAssignments,
            'canUseAssignmentForm' => $canUseAssignmentForm,
            'eligibleWorkers' => $eligibleWorkers,
            'equipmentOptions' => $equipmentOptions,
            'selectedEquipment' => $selectedEquipment,
            'selectedInventory' => $selectedInventory,
            'selectedWorkerHistory' => $selectedWorkerHistory,
            'suggestedSize' => $suggestedSize,
            'sizeWorkers' => $sizeWorkers,
            'selectedSizeWorker' => $this->sizeWorkerId
                && $canViewWorkerSizes
                ? Trabajador::query()->with('datosEppTr')->find($this->sizeWorkerId)
                : null,
            'eppTab' => $this->eppTab,
            'eppAssignments' => $eppAssignments,
            'equipmentCatalog' => $equipmentCatalog,
            'inventoryRecords' => $inventoryRecords,
            'inventoryEquipmentOptions' => $inventoryEquipmentOptions,
            'tallaLabels' => $tallaLabels,
        ])->layout('layouts.app', [
            'title' => 'Seguridad | Capital Humano',
        ]);
    }

    private function activeHistoryQuery(): Builder
    {
        return $this->latestEffectiveHistoryQuery()
            ->vigente();
    }

    private function terminatedHistoryQuery(): Builder
    {
        return $this->latestEffectiveHistoryQuery()
            ->where(function (Builder $query): void {
                $query->vencido()
                    ->orWhere(fn (Builder $query): Builder => $query->inactivo());
            });
    }

    private function latestEffectiveHistoryQuery(): Builder
    {
        return HistorialTrabajador::query()
            ->with(['trabajador', 'obra', 'puesto'])
            ->latestEffective();
    }

    private function searchHistory(Builder $query, ?string $search = null): Builder
    {
        $search = trim($search ?? $this->search);

        if ($search === '') {
            return $query;
        }

        $term = '%'.$search.'%';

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
            });
        });
    }

    private function searchWorkers(Builder $query): Builder
    {
        $search = trim($this->sizeWorkerSearch);

        if ($search === '') {
            return $query;
        }

        $term = '%'.$search.'%';

        return $query->where(function (Builder $searchQuery) use ($term): void {
            $searchQuery->where('nt', 'like', $term)
                ->orWhere('nombre', 'like', $term)
                ->orWhere('apellido_paterno', 'like', $term)
                ->orWhere('apellido_materno', 'like', $term)
                ->orWhere('curp', 'like', $term);
        });
    }

    private function searchEppAssignments(Builder $query, bool $canViewWorkers): Builder
    {
        $search = trim($this->search);

        if ($search === '') {
            return $query;
        }

        $term = '%'.$search.'%';

        return $query->where(function (Builder $searchQuery) use ($term, $canViewWorkers): void {
            $searchQuery->whereHas('equipoSeguridad', function (Builder $equipmentQuery) use ($term): void {
                $equipmentQuery->where('tipo_epp', 'like', $term);
            });

            if ($canViewWorkers) {
                $searchQuery->orWhereHas('trabajador', function (Builder $workerQuery) use ($term): void {
                    $workerQuery->where('nt', 'like', $term)
                        ->orWhere('nombre', 'like', $term)
                        ->orWhere('apellido_paterno', 'like', $term)
                        ->orWhere('apellido_materno', 'like', $term)
                        ->orWhere('curp', 'like', $term);
                });
            }
        });
    }

    private function setSuggestedInventory(int $equipmentId): void
    {
        $this->authorizeAssignmentMutation();
        $this->authorizeAssignmentLookups();

        $equipment = EquipoSeguridad::query()
            ->with('inventarios')
            ->findOrFail($equipmentId);
        $this->authorize('view', $equipment);

        if (! $equipment->activo || $equipment->talla_requerida === null) {
            return;
        }

        $sizeField = match ($equipment->talla_requerida) {
            'ninguna' => null,
            'zapatos' => 'talla_zapatos',
            'overol' => 'talla_overol',
            'camisa' => 'talla_camisa',
            'pantalon' => 'talla_pantalon',
            'chaleco' => 'talla_chaleco',
            'guantes' => 'talla_guantes',
            default => null,
        };
        $suggestedSize = $sizeField === null
            ? null
            : DatosEppTr::query()
                ->where('trabajador_id', $this->assignmentWorkerId)
                ->value($sizeField);

        $this->assignmentInventoryId = $equipment->inventarios
            ->first(fn (InventarioEpp $inventory): bool => $inventory->existencia > 0
                && ($suggestedSize === null
                    ? $inventory->talla === null
                    : $inventory->talla === (string) $suggestedSize))
            ?->id;
    }

    private function suggestedWorkerSize(?DatosEppTr $profile, ?string $sizeType): ?string
    {
        $field = match ($sizeType) {
            'zapatos' => 'talla_zapatos',
            'overol' => 'talla_overol',
            'camisa' => 'talla_camisa',
            'pantalon' => 'talla_pantalon',
            'chaleco' => 'talla_chaleco',
            'guantes' => 'talla_guantes',
            default => null,
        };
        $size = $field === null ? null : $profile?->{$field};

        return filled($size) ? (string) $size : null;
    }

    private function emptyCatalogForm(): array
    {
        return [
            'tipo_epp' => '',
            'talla_zapatos' => '',
            'talla_overol' => '',
            'talla_camisa' => '',
            'talla_pantalon' => '',
            'talla_chaleco' => '',
            'fecha' => '',
            'talla_requerida' => '',
        ];
    }

    private function emptySizeForm(): array
    {
        return [
            'talla_zapatos' => '',
            'talla_overol' => '',
            'talla_camisa' => '',
            'talla_pantalon' => '',
            'talla_chaleco' => '',
            'talla_guantes' => '',
        ];
    }

    private function authorizeSection(string $section): void
    {
        if (in_array($section, ['activos', 'bajas'], true)) {
            $this->authorize('viewAny', Trabajador::class);
        }

        if ($section === 'reportes') {
            $user = auth()->user();
            $canViewReport = (
                $user->can('viewAny', InventarioEpp::class)
                && $user->can('viewAny', EquipoSeguridad::class)
            ) || (
                $user->can('viewAny', EppAsignado::class)
                && $user->can('viewAny', EquipoSeguridad::class)
                && $user->can('viewAny', Trabajador::class)
            ) || (
                $user->can('viewAny', DatosEppTr::class)
                && $user->can('viewAny', Trabajador::class)
            );

            abort_unless($canViewReport, 403);
        }

        if ($section === 'epp') {
            $this->authorizeEppTab($this->eppTab);
        }
    }

    private function authorizeEppTab(string $tab): void
    {
        if ($tab === 'catalogo') {
            $this->authorize('viewAny', EquipoSeguridad::class);

            return;
        }

        if ($tab === 'inventario') {
            $this->authorize('viewAny', InventarioEpp::class);
            $this->authorize('viewAny', EquipoSeguridad::class);

            return;
        }

        if ($tab === 'tallas') {
            $this->authorize('viewAny', DatosEppTr::class);
            $this->authorize('viewAny', Trabajador::class);

            return;
        }

        if ($tab === 'asignaciones') {
            $this->authorize('viewAny', EppAsignado::class);

            return;
        }

        abort_unless($tab === 'asignar', 404);

        $this->authorize('create', EppAsignado::class);
        $this->authorizeAssignmentLookups();
    }

    private function authorizeAssignmentMutation(): void
    {
        $assignment = $this->editingAssignmentId
            ? EppAsignado::query()->findOrFail($this->editingAssignmentId)
            : null;

        $this->authorize($assignment ? 'update' : 'create', $assignment ?? EppAsignado::class);
    }

    private function authorizeAssignmentLookups(): void
    {
        $this->authorize('viewAny', Trabajador::class);
        $this->authorize('viewAny', HistorialTrabajador::class);
        $this->authorize('viewAny', EquipoSeguridad::class);
        $this->authorize('viewAny', InventarioEpp::class);
        $this->authorize('viewAny', DatosEppTr::class);
    }

    private function defaultEppTab(): string
    {
        $user = auth()->user();

        if ($user->can('viewAny', EppAsignado::class)) {
            return 'asignaciones';
        }

        if ($user->can('viewAny', EquipoSeguridad::class)) {
            return 'catalogo';
        }

        if ($user->can('viewAny', InventarioEpp::class)) {
            return 'inventario';
        }

        if ($user->can('viewAny', DatosEppTr::class) && $user->can('viewAny', Trabajador::class)) {
            return 'tallas';
        }

        return 'asignar';
    }

    private function authorizeGerencia(): void
    {
        abort_unless(auth()->check(), 401);
        abort_unless(
            auth()->user()->gerencia?->nombre === 'Seguridad',
            403,
            'No tienes acceso al módulo de Seguridad.',
        );
    }

    private function resetListPages(): void
    {
        $this->resetPage('activePage');
        $this->resetPage('terminatedPage');
        $this->resetPage('eppAssignmentsPage');
        $this->resetPage('equipmentCatalogPage');
        $this->resetPage('inventoryPage');
        $this->resetPage('eligibleWorkersPage');
        $this->resetPage('sizeWorkersPage');
    }
}
