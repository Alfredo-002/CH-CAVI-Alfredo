<?php

namespace App\Livewire\Vacaciones;

use App\Models\Gerencia;
use App\Models\HistorialTrabajador;
use App\Models\Incapacidad;
use App\Models\Trabajador;
use App\Models\Vacacion;
use App\Models\VacacionDiaCuenta;
use App\Models\VacacionPeriodo;
use App\Services\VacacionScheduleService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Query\Builder as QueryBuilder;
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

    public string $vacacionesSearch = '';

    public string $vacacionesFilter = 'activas';

    public string $historialVacacionesSearch = '';

    public string $historialVacacionesYear = '';

    public string $historialVacacionesMonth = '';

    public string $workersSearch = '';

    public string $trabajadorSearch = '';

    public array $trabajadorMatches = [];

    public bool $trabajadorSearchPerformed = false;

    public int $vacacionesPerPage = 10;

    public int $workersPerPage = 10;

    public ?int $vacacionId = null;

    public bool $mostrarFormularioVacacion = false;

    public array $form = [
        'trabajador_id' => '',
        'fecha_inicio' => '',
        'fecha_fin' => '',
        'fecha_regreso' => '',
        'fecha_considerada' => '',
        'anios_considerados' => '',
        'dias_autorizados' => '',
        'tipo' => '',
        'periodos' => [
            2 => ['fecha_inicio' => '', 'fecha_fin' => '', 'fecha_regreso' => ''],
            3 => ['fecha_inicio' => '', 'fecha_fin' => '', 'fecha_regreso' => ''],
        ],
        'dias_cuenta' => [
            1 => '',
            2 => '',
            3 => '',
            4 => '',
            5 => '',
            6 => '',
        ],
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
        if (
            $key === 'fecha_inicio'
            || $key === 'fecha_fin'
            || $key === 'dias_autorizados'
            || str_starts_with((string) $key, 'periodos.')
            || str_starts_with((string) $key, 'dias_cuenta.')
        ) {
            $this->ajustarDiasCuentaDisponibles();
            $this->resetValidation();
        }
    }

    #[Locked]
    public ?int $selectedWorkerId = null;

    #[Locked]
    public ?string $selectedWorkerSearch = null;

    public function buscarTrabajador(): void
    {
        $this->authorizeGerencia();
        $this->authorizeSection('vacaciones');
        $this->authorize('viewAny', HistorialTrabajador::class);

        $search = trim($this->trabajadorSearch);
        $this->trabajadorSearchPerformed = true;
        $this->trabajadorMatches = [];

        if ($this->selectedWorkerId !== null && $this->selectedWorkerSearch !== $search) {
            $this->selectedWorkerId = null;
            $this->selectedWorkerSearch = null;
            $this->form['trabajador_id'] = '';
            $this->resetPendingSchedule();
        }

        if ($search === '') {
            return;
        }

        $matches = $this->matchingActiveWorkerIds($search);

        if (count($matches) === 1) {
            $this->assignSelectedWorker($matches[0]);

            return;
        }

        $this->trabajadorMatches = $matches;
    }

    public function seleccionarTrabajador(int $workerId): void
    {
        $this->authorizeGerencia();
        $this->authorizeSection('vacaciones');
        $this->authorize('viewAny', HistorialTrabajador::class);

        abort_if(
            $this->vacacionId !== null && $workerId !== $this->selectedWorkerId,
            403,
        );

        $matchingIds = $this->matchingActiveWorkerIds(trim($this->trabajadorSearch));
        if (! in_array($workerId, $matchingIds, true)) {
            throw ValidationException::withMessages([
                'trabajadorSearch' => 'Selecciona un trabajador de los resultados de búsqueda.',
            ]);
        }

        $this->assignSelectedWorker($workerId);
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
        $this->selectedWorkerId = null;
        $this->selectedWorkerSearch = null;
        $this->trabajadorSearch = '';
        $this->trabajadorMatches = [];
        $this->trabajadorSearchPerformed = false;
        $this->resetValidation();
    }

    public function editVacacion(int $vacacionId): void
    {
        $this->authorizeGerencia();
        $this->authorizeSection('vacaciones');

        $vacacion = Vacacion::query()
            ->with(['periodos', 'diasCuenta'])
            ->findOrFail($vacacionId);
        $this->authorize('view', $vacacion);
        $this->authorize('update', $vacacion);
        $this->authorize('viewAny', HistorialTrabajador::class);

        $this->section = 'vacaciones';
        $this->vacacionId = $vacacion->id;
        $this->mostrarFormularioVacacion = true;
        $this->selectedWorkerId = $vacacion->trabajador_id;
        $this->form = [
            'trabajador_id' => (string) $vacacion->trabajador_id,
            'fecha_inicio' => $vacacion->fecha_inicio->format('Y-m-d'),
            'fecha_fin' => $vacacion->fecha_fin->format('Y-m-d'),
            'fecha_regreso' => $vacacion->fecha_regreso?->format('Y-m-d') ?? '',
            'fecha_considerada' => $vacacion->fecha_considerada?->format('Y-m-d') ?? '',
            'anios_considerados' => $vacacion->anios_considerados !== null
                ? (string) $vacacion->anios_considerados
                : '',
            'dias_autorizados' => $vacacion->dias_autorizados !== null
                ? (string) $vacacion->dias_autorizados
                : '',
            'tipo' => $vacacion->tipo,
            'periodos' => [
                2 => ['fecha_inicio' => '', 'fecha_fin' => '', 'fecha_regreso' => ''],
                3 => ['fecha_inicio' => '', 'fecha_fin' => '', 'fecha_regreso' => ''],
            ],
            'dias_cuenta' => array_fill(1, 6, ''),
        ];
        foreach ($vacacion->periodos as $periodo) {
            $this->form['periodos'][$periodo->numero] = [
                'fecha_inicio' => $periodo->fecha_inicio->format('Y-m-d'),
                'fecha_fin' => $periodo->fecha_fin->format('Y-m-d'),
                'fecha_regreso' => $periodo->fecha_regreso->format('Y-m-d'),
            ];
        }
        foreach ($vacacion->diasCuenta as $dia) {
            $this->form['dias_cuenta'][$dia->numero] = $dia->fecha->format('Y-m-d');
        }
        $this->trabajadorSearch = $vacacion->trabajador
            ? trim($vacacion->trabajador->nombre.' '.$vacacion->trabajador->apellido_paterno.' '.$vacacion->trabajador->apellido_materno)
            : '';
        $this->selectedWorkerSearch = $this->trabajadorSearch;
        $this->trabajadorMatches = [];
        $this->trabajadorSearchPerformed = false;
        $this->ajustarDiasCuentaDisponibles();
        $this->resetValidation();
    }

    public function cancelVacacionForm(): void
    {
        $this->authorizeGerencia();
        $this->mostrarFormularioVacacion = false;
        $this->vacacionId = null;
        $this->form = $this->emptyVacacionForm();
        $this->selectedWorkerId = null;
        $this->selectedWorkerSearch = null;
        $this->trabajadorSearch = '';
        $this->trabajadorMatches = [];
        $this->trabajadorSearchPerformed = false;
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
            'form.fecha_regreso' => ['required', 'date', 'after:form.fecha_fin'],
            'form.fecha_considerada' => ['required', 'date'],
            'form.anios_considerados' => ['required', 'integer', 'min:0', 'max:65535'],
            'form.dias_autorizados' => ['required', 'integer', 'min:1', 'max:65535'],
            'form.tipo' => ['required', 'string', 'max:50'],
            'form.periodos.2.fecha_inicio' => ['nullable', 'date'],
            'form.periodos.2.fecha_fin' => ['nullable', 'date'],
            'form.periodos.2.fecha_regreso' => ['nullable', 'date'],
            'form.periodos.3.fecha_inicio' => ['nullable', 'date'],
            'form.periodos.3.fecha_fin' => ['nullable', 'date'],
            'form.periodos.3.fecha_regreso' => ['nullable', 'date'],
            'form.dias_cuenta.*' => ['nullable', 'date'],
        ])['form'];
        if (
            $this->selectedWorkerId === null
            || $this->selectedWorkerSearch !== trim($this->trabajadorSearch)
            || (int) $validated['trabajador_id'] !== $this->selectedWorkerId
        ) {
            throw ValidationException::withMessages([
                'form.trabajador_id' => 'Selecciona un trabajador válido mediante la búsqueda.',
            ]);
        }

        $trabajadorId = (int) $validated['trabajador_id'];
        if ($this->vacacionId !== null) {
            $existingVacation = Vacacion::query()->findOrFail($this->vacacionId);
            if ($existingVacation->trabajador_id !== $trabajadorId) {
                throw ValidationException::withMessages([
                    'form.trabajador_id' => 'No es posible cambiar el trabajador de un registro guardado.',
                ]);
            }
        } elseif (! $this->activeHistoryQuery()->where('trabajador_id', $trabajadorId)->exists()) {
            throw ValidationException::withMessages([
                'form.trabajador_id' => 'El trabajador no tiene una situación laboral vigente.',
            ]);
        }

        $periods = $this->validatedPeriods($validated);
        $accountDays = array_filter(
            $validated['dias_cuenta'] ?? [],
            static fn (mixed $date): bool => is_string($date) && $date !== '',
        );
        $this->validateVacationSchedule(
            $periods,
            $accountDays,
            (int) $validated['dias_autorizados'],
        );

        if (
            $this->returnToExpedienteWorkerId !== null
            && $trabajadorId !== $this->returnToExpedienteWorkerId
        ) {
            abort(404);
        }

        $incapacityOverlap = $this->vacationOverlapsIncapacity(
            $trabajadorId,
            $validated['fecha_inicio'],
            $validated['fecha_fin'],
        );

        DB::transaction(function () use ($validated, $periods, $accountDays, $trabajadorId): void {
            Trabajador::query()->whereKey($trabajadorId)->lockForUpdate()->firstOrFail();
            app(VacacionScheduleService::class)->assertNoOverlap(
                $trabajadorId,
                $periods,
                $accountDays,
                $this->vacacionId,
                'form.',
            );

            $attributes = [
                'trabajador_id' => $trabajadorId,
                'fecha_inicio' => $validated['fecha_inicio'],
                'fecha_fin' => $validated['fecha_fin'],
                'fecha_regreso' => $validated['fecha_regreso'] ?: null,
                'fecha_considerada' => $validated['fecha_considerada'],
                'anios_considerados' => $validated['anios_considerados'],
                'dias_autorizados' => $validated['dias_autorizados'],
                'tipo' => $validated['tipo'],
            ];

            if ($this->vacacionId === null) {
                $vacacion = Vacacion::crearConFolio($attributes);
            } else {
                $vacacion = Vacacion::query()->findOrFail($this->vacacionId);
                $vacacion->fill($attributes)->save();
            }

            foreach (array_slice($periods, 1, null, true) as $number => $period) {
                VacacionPeriodo::query()->updateOrCreate(
                    ['vacacion_id' => $vacacion->id, 'numero' => $number],
                    [
                        'trabajador_id' => $trabajadorId,
                        'fecha_inicio' => $period['fecha_inicio'],
                        'fecha_fin' => $period['fecha_fin'],
                        'fecha_regreso' => $period['fecha_regreso'],
                    ],
                );
            }

            foreach ($accountDays as $number => $date) {
                VacacionDiaCuenta::query()->updateOrCreate(
                    ['vacacion_id' => $vacacion->id, 'numero' => $number],
                    ['trabajador_id' => $trabajadorId, 'fecha' => $date],
                );
            }

            if ($this->vacacionId !== null) {
                VacacionPeriodo::query()
                    ->where('vacacion_id', $vacacion->id)
                    ->whereNotIn('numero', array_keys(array_filter(
                        $periods,
                        static fn (int $number): bool => $number > 1,
                        ARRAY_FILTER_USE_KEY,
                    )))
                    ->delete();
                VacacionDiaCuenta::query()
                    ->where('vacacion_id', $vacacion->id)
                    ->whereNotIn('numero', array_keys($accountDays))
                    ->delete();
            }
        });
        $this->mostrarFormularioVacacion = false;
        $this->vacacionId = null;
        $this->form = $this->emptyVacacionForm();
        $this->selectedWorkerId = null;
        $this->selectedWorkerSearch = null;
        $this->trabajadorSearch = '';
        $this->trabajadorMatches = [];
        $this->trabajadorSearchPerformed = false;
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
                    ? Vacacion::query()->with(['trabajador', 'periodos', 'diasCuenta'])->proximas()
                    : ($this->vacacionesFilter === 'en-curso'
                        ? Vacacion::query()->with(['trabajador', 'periodos', 'diasCuenta'])->enCurso()
                        : Vacacion::query()->with(['trabajador', 'periodos', 'diasCuenta'])->operativas()),
                $canViewHistorial,
            )
                ->orderByDesc('fecha_inicio')
                ->orderByDesc('id')
                ->paginate($vacacionesPerPage, ['*'], 'vacacionesPage')
            : null;

        $historialVacaciones = $this->section === 'historial' && $canViewVacaciones && $canViewTrabajadores
            ? $this->searchVacaciones(
                $this->filterHistorialVacaciones(
                    Vacacion::query()->with(['trabajador', 'periodos', 'diasCuenta'])->historicas(),
                ),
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

        $workerMatches = collect();
        $selectedWorker = null;
        $selectedHistory = null;
        $fechaIngreso = null;
        if ($this->mostrarFormularioVacacion && $canViewTrabajadores && $canViewHistorial) {
            if ($this->trabajadorMatches !== []) {
                $workerMatches = $this->activeHistoryQuery()
                    ->with('gerenciaTrabajador')
                    ->whereIn('historial_trabajadores.trabajador_id', $this->trabajadorMatches)
                    ->orderBy('historial_trabajadores.trabajador_id')
                    ->get();
            }

            if ($this->selectedWorkerId !== null) {
                $selectedHistory = $this->activeHistoryQuery()
                    ->with('gerenciaTrabajador')
                    ->where('historial_trabajadores.trabajador_id', $this->selectedWorkerId)
                    ->first();
                $selectedWorker = $selectedHistory?->trabajador
                    ?? Trabajador::query()->find($this->selectedWorkerId);
                $fechaIngreso = $selectedWorker?->historialLaboral()->min('fecha_inicio');

            }
        }
        $daySummary = $this->resumenDiasVacacionales();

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
            'recentVacaciones' => $recentVacaciones,
            'upcomingVacaciones' => $upcomingVacaciones,
            'incapacityOverlap' => $incapacityOverlap,
            'workerMatches' => $workerMatches,
            'selectedWorker' => $selectedWorker,
            'selectedHistory' => $selectedHistory,
            'fechaIngreso' => $fechaIngreso,
            'daySummary' => $daySummary,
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
            'fecha_regreso' => '',
            'fecha_considerada' => '',
            'anios_considerados' => '',
            'dias_autorizados' => '',
            'tipo' => '',
            'periodos' => [
                2 => ['fecha_inicio' => '', 'fecha_fin' => '', 'fecha_regreso' => ''],
                3 => ['fecha_inicio' => '', 'fecha_fin' => '', 'fecha_regreso' => ''],
            ],
            'dias_cuenta' => array_fill(1, 6, ''),
        ];
    }

    private function matchingActiveWorkerIds(string $search): array
    {
        $terms = preg_split('/\s+/u', trim($search), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if ($terms === []) {
            return [];
        }

        $query = $this->activeHistoryQuery();
        foreach ($terms as $term) {
            $like = '%'.$term.'%';
            $query->whereHas('trabajador', function (Builder $workerQuery) use ($like): void {
                $workerQuery->where('nombre', 'like', $like)
                    ->orWhere('apellido_paterno', 'like', $like)
                    ->orWhere('apellido_materno', 'like', $like);
            });
        }

        return $query
            ->orderBy('historial_trabajadores.trabajador_id')
            ->limit(51)
            ->pluck('historial_trabajadores.trabajador_id')
            ->map(static fn (int $id): int => $id)
            ->all();
    }

    private function assignSelectedWorker(int $workerId): void
    {
        if (
            $this->selectedWorkerId !== null
            && $this->selectedWorkerId !== $workerId
        ) {
            $this->resetPendingSchedule();
        }

        $this->selectedWorkerId = $workerId;
        $this->selectedWorkerSearch = trim($this->trabajadorSearch);
        $this->form['trabajador_id'] = (string) $workerId;
        $this->trabajadorMatches = [];
        $this->trabajadorSearchPerformed = false;
        $this->resetValidation();
    }

    private function resetPendingSchedule(): void
    {
        $this->form['fecha_inicio'] = '';
        $this->form['fecha_fin'] = '';
        $this->form['fecha_regreso'] = '';
        $this->form['fecha_considerada'] = '';
        $this->form['anios_considerados'] = '';
        $this->form['dias_autorizados'] = '';
        $this->form['tipo'] = '';
        $this->form['periodos'] = [
            2 => ['fecha_inicio' => '', 'fecha_fin' => '', 'fecha_regreso' => ''],
            3 => ['fecha_inicio' => '', 'fecha_fin' => '', 'fecha_regreso' => ''],
        ];
        $this->form['dias_cuenta'] = array_fill(1, 6, '');
    }

    private function validatedPeriods(array $validated): array
    {
        $form = $validated;
        $periods = [
            1 => [
                'fecha_inicio' => $form['fecha_inicio'],
                'fecha_fin' => $form['fecha_fin'],
                'fecha_regreso' => $form['fecha_regreso'] ?? null,
            ],
        ];

        for ($number = 2; $number <= 3; $number++) {
            $period = $form['periodos'][$number] ?? [];
            $values = [
                'fecha_inicio' => $period['fecha_inicio'] ?? null,
                'fecha_fin' => $period['fecha_fin'] ?? null,
                'fecha_regreso' => $period['fecha_regreso'] ?? null,
            ];
            $hasAnyValue = collect($values)->contains(
                static fn (mixed $value): bool => is_string($value) && $value !== '',
            );

            if (! $hasAnyValue) {
                continue;
            }

            foreach ($values as $field => $value) {
                if (! is_string($value) || $value === '') {
                    throw ValidationException::withMessages([
                        "form.periodos.{$number}.{$field}" => 'Completa las tres fechas del período.',
                    ]);
                }
            }

            if ($values['fecha_fin'] < $values['fecha_inicio']) {
                throw ValidationException::withMessages([
                    "form.periodos.{$number}.fecha_fin" => 'La fecha final debe ser igual o posterior a la inicial.',
                ]);
            }

            if ($values['fecha_regreso'] <= $values['fecha_fin']) {
                throw ValidationException::withMessages([
                    "form.periodos.{$number}.fecha_regreso" => 'La fecha de regreso debe ser posterior al término.',
                ]);
            }

            $previous = $periods[$number - 1] ?? null;
            if ($previous === null) {
                throw ValidationException::withMessages([
                    "form.periodos.{$number}.fecha_inicio" => 'Registra los períodos en orden, sin saltar períodos.',
                ]);
            }

            if (
                $values['fecha_inicio'] <= $previous['fecha_fin']
                || (
                    is_string($previous['fecha_regreso'])
                    && $previous['fecha_regreso'] !== ''
                    && $values['fecha_inicio'] < $previous['fecha_regreso']
                )
            ) {
                throw ValidationException::withMessages([
                    "form.periodos.{$number}.fecha_inicio" => 'El período debe iniciar después del período anterior y su regreso.',
                ]);
            }

            $periods[$number] = $values;
        }

        return $periods;
    }

    private function validateVacationSchedule(
        array $periods,
        array $accountDays,
        int $authorizedDays,
    ): void {
        app(VacacionScheduleService::class)->assertWithinAllowance(
            $periods,
            $accountDays,
            $authorizedDays,
            'form.',
        );

        $seenDays = [];
        foreach ($accountDays as $number => $date) {
            if (isset($seenDays[$date])) {
                throw ValidationException::withMessages([
                    "form.dias_cuenta.{$number}" => 'No puedes repetir una fecha en días a cuenta.',
                ]);
            }

            $seenDays[$date] = true;
            foreach ($periods as $period) {
                if ($date >= $period['fecha_inicio'] && $date <= $period['fecha_fin']) {
                    throw ValidationException::withMessages([
                        "form.dias_cuenta.{$number}" => 'La fecha ya está incluida en un período vacacional.',
                    ]);
                }
            }
        }
    }

    private function resumenDiasVacacionales(): array
    {
        $periods = [
            1 => [
                'fecha_inicio' => $this->form['fecha_inicio'] ?? '',
                'fecha_fin' => $this->form['fecha_fin'] ?? '',
            ],
            2 => $this->form['periodos'][2] ?? [],
            3 => $this->form['periodos'][3] ?? [],
        ];
        $periodDays = [];
        foreach ($periods as $number => $period) {
            $periodDays[$number] = $this->countPeriodDays(
                $period['fecha_inicio'] ?? '',
                $period['fecha_fin'] ?? '',
            );
        }

        $authorizedDays = filter_var(
            $this->form['dias_autorizados'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]],
        );
        $authorizedDays = $authorizedDays === false ? 0 : $authorizedDays;
        $periodDaysUsed = array_sum($periodDays);
        $accountDaysUsed = count(array_filter(
            $this->form['dias_cuenta'] ?? [],
            static fn (mixed $date): bool => is_string($date) && $date !== '',
        ));
        $totalUsedDays = $periodDaysUsed + $accountDaysUsed;
        $remainingDays = max(0, $authorizedDays - $totalUsedDays);
        $accountDaySlots = min(6, max(0, $authorizedDays - $periodDaysUsed));

        return [
            'authorized' => $authorizedDays,
            'periodDays' => $periodDays,
            'periodDaysUsed' => $periodDaysUsed,
            'accountDaysUsed' => $accountDaysUsed,
            'totalUsed' => $totalUsedDays,
            'remaining' => $remainingDays,
            'accountDaySlots' => $accountDaySlots,
            'exceedsAllowance' => $authorizedDays > 0 && $totalUsedDays > $authorizedDays,
        ];
    }

    private function countPeriodDays(mixed $start, mixed $end): int
    {
        if (
            ! is_string($start)
            || ! is_string($end)
            || ! Carbon::hasFormat($start, 'Y-m-d')
            || ! Carbon::hasFormat($end, 'Y-m-d')
            || $end < $start
        ) {
            return 0;
        }

        return (int) Carbon::parse($start)->diffInDays(Carbon::parse($end)) + 1;
    }

    private function ajustarDiasCuentaDisponibles(): void
    {
        $slots = $this->resumenDiasVacacionales()['accountDaySlots'];
        $dates = collect($this->form['dias_cuenta'] ?? [])
            ->filter(static fn (mixed $date): bool => is_string($date) && $date !== '')
            ->values();

        $this->form['dias_cuenta'] = array_fill(1, 6, '');
        foreach ($dates->take($slots) as $index => $date) {
            $this->form['dias_cuenta'][$index + 1] = $date;
        }
    }

    private function vacationOverlapsIncapacity(int $trabajadorId, string $inicio, string $termino): bool
    {
        return Incapacidad::query()
            ->where('trabajador_id', $trabajadorId)
            ->superpuestaCon($inicio, $termino)
            ->exists();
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
            in_array(auth()->user()->gerencia?->nombre, ['CH/Vacaciones', Gerencia::CONSULTA_GLOBAL], true),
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
                'historial_trabajadores.gerencia_trabajador_id',
                'historial_trabajadores.registro_patronal',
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
                'gerencia',
                'gerenciaTrabajador',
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
    ): Builder {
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
                $searchQuery->orWhereHas('trabajador.historialLaboral.obra', fn (Builder $obraQuery): Builder => $obraQuery->where('nombre', 'like', $term)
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
                    $workerQuery->orWhereHas('vacaciones', fn (Builder $vacacionQuery): Builder => $vacacionQuery->where('folio', 'like', $term)
                    );
                }
            })->orWhereHas('obra', fn (Builder $obraQuery): Builder => $obraQuery->where('nombre', 'like', $term)
            )->orWhereHas('departamento', fn (Builder $departmentQuery): Builder => $departmentQuery->where('nombre', 'like', $term)
            )->orWhereHas('puesto', fn (Builder $positionQuery): Builder => $positionQuery->where('nombre', 'like', $term)
            );
        });
    }
}
