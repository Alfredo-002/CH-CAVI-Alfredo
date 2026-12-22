<?php

namespace App\Livewire\Nominas;

use App\Models\CambioSalarial;
use App\Models\Contrato;
use App\Models\Empresa;
use App\Models\HistorialTrabajador;
use App\Models\Incapacidad;
use App\Models\MovimientoAfiliatorio;
use App\Models\Trabajador;
use App\Services\BajaLaboralService;
use App\Support\IncapacidadStatistics;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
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

    public string $incapacitiesPeriod = '12-months';

    public string $salaryStatus = 'activos';

    public int $perPage = 10;

    public ?int $editingIncapacityId = null;

    public bool $showIncapacityForm = false;

    public bool $showTerminationForm = false;

    public bool $showSalaryForm = false;

    public bool $showContractForm = false;

    public bool $showAffiliationMovementForm = false;

    public ?int $editingContractId = null;

    #[Locked]
    public ?int $viewingContractId = null;

    #[Locked]
    public ?int $returnToExpedienteWorkerId = null;

    #[Locked]
    public ?int $salaryHistoryId = null;

    public array $terminationForm = [
        'historial_id' => '',
        'fecha_baja' => '',
    ];

    public array $incapacityForm = [
        'trabajador_id' => '',
        'tipo' => '',
        'fecha_inicio' => '',
        'fecha_termino' => '',
    ];

    public array $salaryForm = [
        'salario_base' => '',
        'salario_diario' => '',
        'fecha_efectiva' => '',
        'observaciones' => '',
    ];

    public array $contractForm = [
        'trabajador_id' => '',
        'tipo' => '',
        'fecha_registro' => '',
        'documento' => null,
    ];

    public array $affiliationMovementForm = [
        'trabajador_id' => '',
        'empresa_id' => '',
        'tipo' => '',
        'fecha_movimiento' => '',
        'registro_patronal' => '',
    ];

    public string $contractSearch = '';

    public string $movementSearch = '';

    public string $contractWorkerSearch = '';

    public string $movementWorkerSearch = '';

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

    public function openContractForm(): void
    {
        $this->authorize('create', Contrato::class);
        abort_unless($this->section === 'contratos', 409);

        $this->showContractForm = true;
        $this->editingContractId = null;
        $this->viewingContractId = null;
        $this->contractForm = [
            'trabajador_id' => '',
            'tipo' => '',
            'fecha_registro' => '',
            'documento' => null,
        ];
        $this->contractWorkerSearch = '';
        $this->resetValidation();
    }

    public function editContract(int $contractId): void
    {
        $contract = Contrato::query()->with('trabajador')->findOrFail($contractId);
        $this->authorize('update', $contract);
        abort_unless($this->section === 'contratos', 409);

        $this->showContractForm = true;
        $this->editingContractId = $contract->id;
        $this->viewingContractId = null;
        $this->contractForm = [
            'trabajador_id' => (string) $contract->trabajador_id,
            'tipo' => $contract->tipo,
            'fecha_registro' => $contract->fecha_registro?->toDateString() ?? '',
            'documento' => null,
        ];
        $this->contractWorkerSearch = trim(
            ($contract->trabajador->nt ?? '').' '.
            implode(' ', array_filter([
                $contract->trabajador->nombre ?? '',
                $contract->trabajador->apellido_paterno ?? '',
                $contract->trabajador->apellido_materno ?? '',
            ]))
        );
        $this->resetValidation();
    }

    public function cancelContractForm(): void
    {
        $this->showContractForm = false;
        $this->editingContractId = null;
        $this->contractWorkerSearch = '';
        $this->resetValidation();
    }

    public function showContractDetail(int $contractId): void
    {
        $contract = Contrato::query()->findOrFail($contractId);
        $this->authorize('view', $contract);
        abort_unless($this->section === 'contratos', 409);

        $this->viewingContractId = $contract->id;
        $this->showContractForm = false;
        $this->editingContractId = null;
    }

    public function closeContractDetail(): void
    {
        $this->viewingContractId = null;
    }

    public function saveContract(): void
    {
        abort_unless($this->section === 'contratos' && $this->showContractForm, 409);

        $contract = $this->editingContractId !== null
            ? Contrato::query()->findOrFail($this->editingContractId)
            : null;
        $this->authorize($contract ? 'update' : 'create', $contract ?? Contrato::class);

        $validated = $this->validate([
            'contractForm.trabajador_id' => [
                'required',
                'integer',
                Rule::exists('trabajadors', 'id')->whereNull('deleted_at'),
            ],
            'contractForm.tipo' => ['required', 'string', Rule::in(Contrato::TIPOS)],
            'contractForm.fecha_registro' => ['required', 'date'],
            'contractForm.documento' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:20480'],
        ])['contractForm'];

        $document = $validated['documento'] ?? null;
        unset($validated['documento']);
        $attributes = array_intersect_key($validated, array_flip([
            'trabajador_id',
            'tipo',
            'fecha_registro',
        ]));
        $oldDocumentPath = $contract?->documento_path;

        if ($document !== null) {
            $path = $document->store('contratos/documentos', 'local');
            abort_unless(is_string($path), 500, 'No se pudo almacenar el contrato adjunto.');
            $attributes['documento_path'] = $path;
        }

        if ($contract) {
            $contract->update($attributes);
        } else {
            Contrato::create($attributes);
        }

        if ($document !== null && filled($oldDocumentPath)) {
            Storage::disk('local')->delete($oldDocumentPath);
        }

        $this->showContractForm = false;
        $this->editingContractId = null;
        $this->contractWorkerSearch = '';
        $this->contractForm['documento'] = null;
        $this->resetValidation();
        session()->flash('status', $contract ? 'Contrato actualizado.' : 'Contrato registrado.');
    }

    public function openAffiliationMovementForm(): void
    {
        $this->authorize('create', MovimientoAfiliatorio::class);
        abort_unless($this->section === 'movimientos-afiliatorios', 409);

        $this->showAffiliationMovementForm = true;
        $this->affiliationMovementForm = [
            'trabajador_id' => '',
            'empresa_id' => '',
            'tipo' => '',
            'fecha_movimiento' => '',
            'registro_patronal' => '',
        ];
        $this->movementWorkerSearch = '';
        $this->resetValidation();
    }

    public function cancelAffiliationMovementForm(): void
    {
        $this->showAffiliationMovementForm = false;
        $this->movementWorkerSearch = '';
        $this->resetValidation();
    }

    public function saveAffiliationMovement(): void
    {
        $this->authorize('create', MovimientoAfiliatorio::class);
        abort_unless($this->section === 'movimientos-afiliatorios' && $this->showAffiliationMovementForm, 409);

        $rules = [
            'affiliationMovementForm.trabajador_id' => [
                'required',
                'integer',
                Rule::exists('trabajadors', 'id')->whereNull('deleted_at'),
            ],
            'affiliationMovementForm.empresa_id' => ['required', 'integer', 'exists:empresas,id'],
            'affiliationMovementForm.tipo' => ['required', 'string', Rule::in(MovimientoAfiliatorio::TIPOS)],
            'affiliationMovementForm.fecha_movimiento' => ['required', 'date'],
            'affiliationMovementForm.registro_patronal' => ['nullable', 'string', 'max:100'],
        ];

        $validated = $this->validate($rules)['affiliationMovementForm'];
        $attributes = array_intersect_key($validated, array_flip([
            'trabajador_id',
            'empresa_id',
            'tipo',
            'fecha_movimiento',
            'registro_patronal',
        ]));

        MovimientoAfiliatorio::create($attributes);
        $this->showAffiliationMovementForm = false;
        $this->movementWorkerSearch = '';
        $this->resetValidation();
        session()->flash('status', 'Movimiento afiliatorio registrado.');
    }

    public function updatingPerPage(): void
    {
        $this->resetListPages();
    }

    public function updatingIncapacitiesPeriod(): void
    {
        $this->resetPage('incapacityHistoryPage');
    }

    public function updatingSalaryStatus(): void
    {
        $this->resetPage('salaryWorkersPage');
    }

    public function updatingContractSearch(): void
    {
        $this->resetPage('contractsPage');
    }

    public function updatingMovementSearch(): void
    {
        $this->resetPage('affiliationMovementsPage');
    }

    public function openSection(string $section): void
    {
        abort_unless(
            in_array($section, ['inicio', 'expedientes', 'bajas', 'incapacidades', 'historial-incapacidades', 'salarios', 'contratos', 'movimientos-afiliatorios', 'reportes'], true),
            404,
        );

        $this->authorizeSection($section);
        $this->section = $section;
        $this->showIncapacityForm = false;
        $this->editingIncapacityId = null;
        $this->showTerminationForm = false;
        $this->showSalaryForm = false;
        $this->showContractForm = false;
        $this->viewingContractId = null;
        $this->showAffiliationMovementForm = false;
        $this->editingContractId = null;
        $this->salaryHistoryId = null;
        $this->terminationForm = [
            'historial_id' => '',
            'fecha_baja' => '',
        ];
        $this->resetListPages();
    }

    public function showSalaryDetail(int $historyId): void
    {
        $this->authorize('viewAny', CambioSalarial::class);
        abort_unless($this->section === 'salarios', 409);

        $history = $this->findLatestSalaryHistory($historyId);
        $this->authorize('viewAny', CambioSalarial::class);

        $this->salaryHistoryId = $history->id;
        $this->showSalaryForm = false;
        $this->salaryForm = $this->emptySalaryForm();
    }

    public function closeSalaryDetail(): void
    {
        $this->authorize('viewAny', CambioSalarial::class);
        abort_unless($this->section === 'salarios', 409);

        $this->salaryHistoryId = null;
        $this->showSalaryForm = false;
        $this->salaryForm = $this->emptySalaryForm();
        $this->resetValidation();
    }

    public function openSalaryForm(): void
    {
        $this->authorize('create', CambioSalarial::class);
        abort_unless($this->section === 'salarios' && $this->salaryHistoryId !== null, 409);

        $history = $this->findLatestSalaryHistory($this->salaryHistoryId);
        abort_unless($history->estaVigente(), 403);

        $this->showSalaryForm = true;
        $this->salaryForm = [
            'salario_base' => $this->effectiveSalaryValues($history)['salario_base'],
            'salario_diario' => $this->effectiveSalaryValues($history)['salario_diario'],
            'fecha_efectiva' => today()->toDateString(),
            'observaciones' => '',
        ];
        $this->resetValidation();
    }

    public function cancelSalaryForm(): void
    {
        $this->authorize('viewAny', CambioSalarial::class);
        abort_unless($this->section === 'salarios', 409);

        $this->showSalaryForm = false;
        $this->salaryForm = $this->emptySalaryForm();
        $this->resetValidation();
    }

    public function saveSalaryChange(): void
    {
        $this->authorize('create', CambioSalarial::class);
        abort_unless(
            $this->section === 'salarios'
                && $this->showSalaryForm
                && $this->salaryHistoryId !== null,
            409,
        );

        DB::transaction(function (): void {
            $history = HistorialTrabajador::query()
                ->whereKey($this->salaryHistoryId)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($history->estaVigente(), 403);

            $latestEffectiveDate = $history->cambiosSalariales()
                ->max('fecha_efectiva') ?? $history->fecha_inicio->toDateString();
            $rules = [
                'salaryForm.salario_base' => ['required', 'numeric', 'min:0', 'max:99999999.99', 'decimal:0,2'],
                'salaryForm.salario_diario' => ['required', 'numeric', 'min:0', 'max:99999999.99', 'decimal:0,2'],
                'salaryForm.fecha_efectiva' => [
                    'required',
                    'date',
                    'after_or_equal:'.$latestEffectiveDate,
                    Rule::unique('cambios_salariales', 'fecha_efectiva')
                        ->where('historial_trabajador_id', $history->id),
                ],
                'salaryForm.observaciones' => ['nullable', 'string', 'max:2000'],
            ];

            if ($history->fecha_fin !== null) {
                $rules['salaryForm.fecha_efectiva'][] = 'before_or_equal:'.$history->fecha_fin->toDateString();
            }

            $validated = $this->validate($rules)['salaryForm'];
            $previousChange = $history->cambiosSalariales()
                ->whereDate('fecha_efectiva', '<', $validated['fecha_efectiva'])
                ->orderByDesc('fecha_efectiva')
                ->orderByDesc('id')
                ->first();
            $previousBase = $previousChange?->salario_base_nuevo ?? $history->salario_base;
            $previousDaily = $previousChange?->salario_diario_nuevo ?? $history->salario_diario;

            if (
                number_format((float) $validated['salario_base'], 2, '.', '') === number_format((float) $previousBase, 2, '.', '')
                && number_format((float) $validated['salario_diario'], 2, '.', '') === number_format((float) $previousDaily, 2, '.', '')
            ) {
                throw ValidationException::withMessages([
                    'salaryForm.salario_diario' => 'Captura un salario distinto al vigente para esa fecha.',
                ]);
            }

            $history->cambiosSalariales()->create([
                'user_id' => auth()->id(),
                'salario_base_anterior' => $previousBase,
                'salario_diario_anterior' => $previousDaily,
                'salario_base_nuevo' => $validated['salario_base'],
                'salario_diario_nuevo' => $validated['salario_diario'],
                'fecha_efectiva' => $validated['fecha_efectiva'],
                'observaciones' => $validated['observaciones'] ?: null,
            ]);
        });

        $this->showSalaryForm = false;
        $this->salaryForm = $this->emptySalaryForm();
        $this->resetListPages();
        session()->flash('status', 'El cambio salarial se registró correctamente.');
    }

    public function openTerminationForm(): void
    {
        $this->authorize('registerSeparation', HistorialTrabajador::class);
        $this->authorize('viewAny', Trabajador::class);
        abort_unless($this->section === 'bajas', 409);

        $this->showTerminationForm = true;
        $this->terminationForm = [
            'historial_id' => '',
            'fecha_baja' => '',
        ];
        $this->resetValidation();
    }

    public function updatedTerminationForm(mixed $value, ?string $key = null): void
    {
        if ($key === 'historial_id') {
            $this->terminationForm['fecha_baja'] = '';
            $this->resetValidation('terminationForm.fecha_baja');
        }
    }

    public function cancelTerminationForm(): void
    {
        $this->showTerminationForm = false;
        $this->terminationForm = [
            'historial_id' => '',
            'fecha_baja' => '',
        ];
        $this->resetValidation();
    }

    public function registerTermination(): void
    {
        $this->authorize('registerSeparation', HistorialTrabajador::class);
        $this->authorize('viewAny', Trabajador::class);
        abort_unless($this->section === 'bajas' && $this->showTerminationForm, 409);

        $historyId = filter_var(
            $this->terminationForm['historial_id'] ?? null,
            FILTER_VALIDATE_INT,
        );
        abort_unless($historyId !== false && $historyId !== null, 404);

        DB::transaction(function () use ($historyId): void {
            $history = $this->terminationCandidatesQuery()
                ->whereKey($historyId)
                ->lockForUpdate()
                ->firstOrFail();

            $this->authorize('registerSeparation', $history);

            $validated = $this->validate([
                'terminationForm.historial_id' => [
                    'required',
                    'integer',
                    Rule::in([$history->id]),
                ],
                'terminationForm.fecha_baja' => [
                    'required',
                    'date',
                    'after_or_equal:'.$history->fecha_inicio->toDateString(),
                ],
            ])['terminationForm'];

            $history->update([
                'fecha_fin' => $validated['fecha_baja'],
                'activo' => false,
            ]);

            // Liberar asignaciones de equipo electrónico activas del trabajador.
            app(BajaLaboralService::class)->liberarEquipos(
                $history->trabajador_id,
                $validated['fecha_baja'],
            );
        });

        $this->cancelTerminationForm();
        $this->resetListPages();
        session()->flash('status', 'Baja laboral registrada correctamente.');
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
        $canRegisterTermination = $user->can('registerSeparation', HistorialTrabajador::class);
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
            ? $this->searchHistory($this->terminatedHistoryQuery(false))
                ->orderByDesc('fecha_fin')
                ->orderByDesc('fecha_inicio')
                ->orderByDesc('id')
                ->paginate($perPage, ['*'], 'terminatedPage')
            : null;

        $terminationCandidates = $this->showTerminationForm && $canRegisterTermination
            ? $this->terminationCandidatesQuery()
                ->orderByDesc('fecha_inicio')
                ->orderByDesc('id')
                ->get()
            : collect();
        $selectedTerminationHistory = $this->showTerminationForm
            && is_scalar($this->terminationForm['historial_id'] ?? null)
            && filled($this->terminationForm['historial_id'])
            ? $this->terminationCandidatesQuery()
                ->whereKey($this->terminationForm['historial_id'])
                ->first()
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

        $contracts = $this->section === 'contratos' && $user->can('viewAny', Contrato::class)
            ? Contrato::query()
                ->with('trabajador')
                ->whereHas('trabajador', function (Builder $query): void {
                    $query->when(
                        filled($this->contractSearch),
                        fn (Builder $workerQuery): Builder => $workerQuery
                            ->where('nt', 'like', '%'.$this->contractSearch.'%')
                            ->orWhere('nombre', 'like', '%'.$this->contractSearch.'%')
                            ->orWhere('apellido_paterno', 'like', '%'.$this->contractSearch.'%')
                            ->orWhere('apellido_materno', 'like', '%'.$this->contractSearch.'%'),
                    );
                })
                ->orderByDesc('fecha_registro')
                ->orderByDesc('id')
                ->paginate($perPage, ['*'], 'contractsPage')
            : null;

        $selectedContract = $this->viewingContractId !== null
            && $this->section === 'contratos'
            && $user->can('viewAny', Contrato::class)
                ? Contrato::query()->with('trabajador')->findOrFail($this->viewingContractId)
                : null;
        if ($selectedContract !== null) {
            $this->authorize('view', $selectedContract);
        }

        $affiliationMovements = $this->section === 'movimientos-afiliatorios' && $user->can('viewAny', MovimientoAfiliatorio::class)
            ? MovimientoAfiliatorio::query()
                ->with(['trabajador', 'empresa'])
                ->where(function (Builder $query): void {
                    if (filled($this->movementSearch)) {
                        $search = '%'.$this->movementSearch.'%';
                        $query->whereHas('trabajador', fn (Builder $workerQuery): Builder => $workerQuery
                            ->where('nt', 'like', $search)
                            ->orWhere('nombre', 'like', $search)
                            ->orWhere('apellido_paterno', 'like', $search)
                            ->orWhere('apellido_materno', 'like', $search));
                    }
                })
                ->orderByDesc('fecha_movimiento')
                ->orderByDesc('id')
                ->paginate($perPage, ['*'], 'affiliationMovementsPage')
            : null;

        $salaryWorkers = $this->section === 'salarios' && $user->can('viewAny', CambioSalarial::class)
            ? $this->salaryDirectoryQuery()
                ->when(
                    $this->salaryStatus === 'activos',
                    fn (Builder $query): Builder => $query->vigente(),
                )
                ->when(
                    $this->salaryStatus === 'bajas',
                    fn (Builder $query): Builder => $query->where(
                        fn (Builder $statusQuery): Builder => $statusQuery
                            ->vencido()
                            ->orWhere(fn (Builder $inactiveQuery): Builder => $inactiveQuery->inactivo()),
                    ),
                )
                ->orderByDesc('fecha_inicio')
                ->orderByDesc('id')
                ->paginate($perPage, ['*'], 'salaryWorkersPage')
            : null;

        if ($salaryWorkers !== null) {
            $salaryWorkers->through(function (HistorialTrabajador $history): HistorialTrabajador {
                $salary = $this->effectiveSalaryValues($history);
                $history->setAttribute('salario_base_vigente', $salary['salario_base']);
                $history->setAttribute('salario_diario_vigente', $salary['salario_diario']);

                return $history;
            });
        }

        $selectedSalaryHistory = $this->section === 'salarios' && $this->salaryHistoryId !== null
            ? $this->findLatestSalaryHistory($this->salaryHistoryId)
            : null;
        if ($selectedSalaryHistory !== null) {
            $this->authorize('viewAny', CambioSalarial::class);
            $salary = $this->effectiveSalaryValues($selectedSalaryHistory);
            $selectedSalaryHistory->setAttribute('salario_base_vigente', $salary['salario_base']);
            $selectedSalaryHistory->setAttribute('salario_diario_vigente', $salary['salario_diario']);
            $selectedSalaryHistory->setAttribute(
                'inicio_vigencia_salarial',
                $this->effectiveSalaryChange($selectedSalaryHistory)?->fecha_efectiva
                    ?? $selectedSalaryHistory->fecha_inicio,
            );
        }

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
            'terminationCandidates' => $terminationCandidates,
            'selectedTerminationHistory' => $selectedTerminationHistory,
            'incapacities' => $incapacities,
            'incapacityHistory' => $incapacityHistory,
            'contracts' => $contracts,
            'selectedContract' => $selectedContract,
            'affiliationMovements' => $affiliationMovements,
            'empresas' => Empresa::query()->orderBy('razon_social')->get(['id', 'razon_social', 'rfc']),
            'contractWorkers' => filled($this->contractWorkerSearch)
                ? Trabajador::query()
                    ->where(function (Builder $query): void {
                        $search = '%'.$this->contractWorkerSearch.'%';
                        $query->where('nt', 'like', $search)
                            ->orWhere('nombre', 'like', $search)
                            ->orWhere('apellido_paterno', 'like', $search)
                            ->orWhere('apellido_materno', 'like', $search);
                    })
                    ->orderBy('apellido_paterno')
                    ->orderBy('nombre')
                    ->limit(20)
                    ->get(['id', 'nt', 'nombre', 'apellido_paterno', 'apellido_materno'])
                : collect(),
            'movementWorkers' => filled($this->movementWorkerSearch)
                ? Trabajador::query()
                    ->where(function (Builder $query): void {
                        $search = '%'.$this->movementWorkerSearch.'%';
                        $query->where('nt', 'like', $search)
                            ->orWhere('nombre', 'like', $search)
                            ->orWhere('apellido_paterno', 'like', $search)
                            ->orWhere('apellido_materno', 'like', $search);
                    })
                    ->orderBy('apellido_paterno')
                    ->orderBy('nombre')
                    ->limit(20)
                    ->get(['id', 'nt', 'nombre', 'apellido_paterno', 'apellido_materno'])
                : collect(),
            'salaryWorkers' => $salaryWorkers,
            'selectedSalaryHistory' => $selectedSalaryHistory,
            'salaryChanges' => $selectedSalaryHistory?->cambiosSalariales
                ->sortByDesc('fecha_efectiva')
                ->values() ?? collect(),
            'canViewSalary' => $user->can('viewAny', CambioSalarial::class),
            'canModifySalary' => $user->can('create', CambioSalarial::class),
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
            'canRegisterTermination' => $canRegisterTermination,
        ])->layout('layouts.app', [
            'title' => 'Nóminas | Capital Humano',
        ]);
    }

    private function activeHistoryQuery(bool $includeSalary): Builder
    {
        return $this->latestEffectiveHistoryQuery($includeSalary)
            ->vigente();
    }

    private function terminationCandidatesQuery(): Builder
    {
        return $this->activeHistoryQuery(false)
            ->whereHas('trabajador');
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
            'historial_trabajadores.gerencia_id',
            'historial_trabajadores.gerencia_trabajador_id',
            'historial_trabajadores.departamento_id',
            'historial_trabajadores.obra_id',
            'historial_trabajadores.puesto_id',
            'historial_trabajadores.fecha_inicio',
            'historial_trabajadores.fecha_fin',
            'historial_trabajadores.activo',
        ];

        if ($includeSalary) {
            $columns[] = 'historial_trabajadores.salario_base';
            $columns[] = 'historial_trabajadores.salario_diario';
            $columns[] = 'historial_trabajadores.registro_patronal';
        }

        $today = today()->toDateString();

        return HistorialTrabajador::query()
            ->select($columns)
            ->with([
                'trabajador',
                'gerenciaTrabajador',
                'gerencia',
                'departamento',
                'obra',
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
        if ($section === 'contratos') {
            $this->authorize('viewAny', Contrato::class);

            return;
        }

        if ($section === 'movimientos-afiliatorios') {
            $this->authorize('viewAny', MovimientoAfiliatorio::class);

            return;
        }

        if ($section === 'salarios') {
            $this->authorize('viewAny', CambioSalarial::class);

            return;
        }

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
        $this->resetPage('salaryWorkersPage');
        $this->resetPage('contractsPage');
        $this->resetPage('affiliationMovementsPage');
    }

    private function salaryDirectoryQuery(): Builder
    {
        return $this->searchHistory(
            $this->latestEffectiveHistoryQuery(true)
                ->whereHas('trabajador')
                ->with([
                    'cambiosSalariales' => fn ($query) => $query
                        ->orderByDesc('fecha_efectiva')
                        ->orderByDesc('id'),
                ]),
        );
    }

    private function findLatestSalaryHistory(int $historyId): HistorialTrabajador
    {
        return $this->latestEffectiveHistoryQuery(true)
            ->whereKey($historyId)
            ->with([
                'cambiosSalariales.usuario',
                'trabajador',
                'gerenciaTrabajador',
                'gerencia',
                'departamento',
                'obra',
                'puesto',
            ])
            ->firstOrFail();
    }

    private function effectiveSalaryValues(HistorialTrabajador $history): array
    {
        $change = $this->effectiveSalaryChange($history);

        return [
            'salario_base' => $change?->salario_base_nuevo ?? $history->salario_base,
            'salario_diario' => $change?->salario_diario_nuevo ?? $history->salario_diario,
        ];
    }

    private function effectiveSalaryChange(HistorialTrabajador $history): ?CambioSalarial
    {
        return $history->cambiosSalariales
            ->filter(fn (CambioSalarial $change): bool => $change->fecha_efectiva->lte(today())
            )
            ->sortByDesc('fecha_efectiva')
            ->first();
    }

    private function emptySalaryForm(): array
    {
        return [
            'salario_base' => '',
            'salario_diario' => '',
            'fecha_efectiva' => '',
            'observaciones' => '',
        ];
    }
}
