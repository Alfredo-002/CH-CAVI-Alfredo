<?php

namespace App\Livewire\Sistemas;

use App\Models\EquipoAsignado;
use App\Models\EquipoElectronico;
use App\Models\FallaEquipoElectronico;
use App\Models\HistorialTrabajador;
use App\Models\IncidenciaEquipoElectronico;
use App\Models\Obra;
use App\Models\Trabajador;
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
use RuntimeException;
use Throwable;

class Inicio extends Component
{
    use AuthorizesRequests;
    use WithFileUploads;
    use WithPagination;

    public string $section = 'inicio';
    public string $search = '';
    public int $perPage = 10;

    #[Locked]
    public ?int $returnToExpedienteWorkerId = null;

    /*
    |--------------------------------------------------------------------------
    | Formulario: equipo
    |--------------------------------------------------------------------------
    */

    public ?int $equipoId = null;
    public ?int $obra_id = null;
    public string $act_ina = '';
    public string $marca = '';
    public string $modelo = '';
    public string $no_serie = '';
    public string $procesador = '';
    public string $color = '';
    public string $hd = '';
    public string $ram = '';
    public string $os = '';
    public string $fecha_alta = '';
    public $foto = null;
    public ?string $fotoActual = null;
    public string $costos = '';
    public string $tipo_dispositivo = '';

    /*
    |--------------------------------------------------------------------------
    | Formulario: asignación
    |--------------------------------------------------------------------------
    */

    public ?int $equipo_electronico_id = null;
    public ?int $trabajador_id = null;
    public string $asignacion_fecha_alta = '';
    public ?string $asignacion_fecha_baja = null;

    /*
    |--------------------------------------------------------------------------
    | Formulario: falla
    |--------------------------------------------------------------------------
    */

    public ?int $falla_equipo_electronico_id = null;
    public string $falla = '';
    public string $descripcion = '';
    public string $falla_fecha = '';
    public ?int $detalleEquipoId = null;

    /*
    |--------------------------------------------------------------------------
    | Formulario: resolver falla
    |--------------------------------------------------------------------------
    */

    public ?int $resolvingFallaId = null;
    public string $falla_solucion = '';
    public string $falla_fecha_solucion = '';

    /*
    |--------------------------------------------------------------------------
    | Formulario: robo o extravío
    |--------------------------------------------------------------------------
    */

    public ?int $incidencia_equipo_electronico_id = null;
    public string $incidencia_tipo = '';
    public string $incidencia_fecha = '';
    public ?string $incidencia_observaciones = null;

    public function mount(): void
    {
        abort_unless(auth()->check(), 401);

        abort_unless(
            auth()->user()->gerencia?->nombre === 'Sistemas',
            403,
            'No tienes acceso al módulo de Sistemas.'
        );

        $this->authorize('viewAny', EquipoElectronico::class);

        $this->fecha_alta = now()->toDateString();
        $this->asignacion_fecha_alta = now()->toDateString();
        $this->falla_fecha = now()->toDateString();
        $this->falla_fecha_solucion = now()->toDateString();
        $this->incidencia_fecha = now()->toDateString();

        if (request()->boolean('desde_expediente')) {
            $assignmentId = filter_var(request()->query('editar_asignacion'), FILTER_VALIDATE_INT);
            $workerId = filter_var(request()->query('trabajador'), FILTER_VALIDATE_INT);
            $assignment = EquipoAsignado::query()->findOrFail($assignmentId ?: 0);
            abort_unless($workerId && $assignment->trabajador_id === $workerId, 404);
            $this->authorize('update', $assignment);
            $this->authorize('viewAny', EquipoAsignado::class);

            $this->returnToExpedienteWorkerId = $workerId;
            $this->section = 'dispositivos-usuario';
        }
    }

    public function viewEquipoDetails(int $id): void
    {
        $equipo = EquipoElectronico::query()->findOrFail($id);

        $this->authorize('view', $equipo);

        $this->detalleEquipoId = $equipo->id;
    }

    public function closeEquipoDetails(): void
    {
        $this->detalleEquipoId = null;
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    /*
    |--------------------------------------------------------------------------
    | Navegación interna
    |--------------------------------------------------------------------------
    */

    public function openSection(string $section): void
    {
        $allowed = [
            'inicio',
            'nuevo-equipo',
            'asignar-equipo',
            'fallas',
            'historial-fallas',
            'robo-extravio',
            'dispositivos-usuario',
            'inventario',
            'reportes',
        ];

        abort_unless(in_array($section, $allowed, true), 404);

        match ($section) {
            'nuevo-equipo' => $this->authorize(
                'create',
                EquipoElectronico::class
            ),

            'asignar-equipo' => $this->authorize(
                'create',
                EquipoAsignado::class
            ),

            'fallas' => $this->authorize(
                'viewAny',
                FallaEquipoElectronico::class
            ),

            'historial-fallas' => $this->authorize(
                'viewAny',
                FallaEquipoElectronico::class
            ),

            'robo-extravio' => $this->authorize(
                'viewAny',
                IncidenciaEquipoElectronico::class
            ),

            'dispositivos-usuario' => $this->authorize(
                'viewAny',
                EquipoAsignado::class
            ),

            'reportes' => $this->authorizeReports(),

            default => $this->authorize(
                'viewAny',
                EquipoElectronico::class
            ),
        };

        if ($section === 'nuevo-equipo' || $this->section === 'nuevo-equipo') {
            $this->resetEquipoForm();
        }

        $this->section = $section;
        $this->resetPage();
        $this->resetPage('asignacionesPage');
        $this->resetPage('fallasPage');
        $this->resetPage('historialFallasPage');
        $this->resetPage('incidenciasPage');
        $this->resetValidation();
    }

    /*
    |--------------------------------------------------------------------------
    | Equipos electrónicos
    |--------------------------------------------------------------------------
    */

    protected function equipoRules(): array
    {
        return [
            'obra_id' => ['required', 'integer', 'exists:obras,id'],
            'act_ina' => [
                'required',
                'string',
                Rule::in(['activo', 'inactivo']),
            ],
            'marca' => ['required', 'string', 'max:20'],
            'modelo' => ['required', 'string', 'max:30'],
            'no_serie' => ['required', 'string', 'max:50'],
            'procesador' => ['required', 'string', 'max:50'],
            'color' => ['required', 'string', 'max:15'],
            'hd' => ['required', 'string', 'max:15'],
            'ram' => ['required', 'string', 'max:15'],
            'os' => ['required', 'string', 'max:50'],
            'fecha_alta' => ['required', 'date'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'costos' => [
                'required',
                'numeric',
                'decimal:0',
                'between:-9999999999,9999999999',
            ],
            'tipo_dispositivo' => ['required', 'string', 'max:50'],
        ];
    }

    public function saveEquipo(): void
    {
        $this->authorize('create', EquipoElectronico::class);

        $data = $this->validate($this->equipoRules());
        $uploadedPhoto = $this->foto;
        unset($data['foto']);

        $newPhotoPath = null;

        try {
            if ($uploadedPhoto) {
                $newPhotoPath = $uploadedPhoto->store('equipos/fotos', 'public');

                if (! is_string($newPhotoPath)) {
                    throw new RuntimeException('No se pudo guardar la fotografía del equipo.');
                }
            }

            $data['foto'] = $newPhotoPath;

            DB::transaction(
                fn () => EquipoElectronico::query()->create($data)
            );
        } catch (Throwable $exception) {
            if ($newPhotoPath !== null) {
                Storage::disk('public')->delete($newPhotoPath);
            }

            throw $exception;
        }

        $this->resetEquipoForm();

        session()->flash(
            'success',
            'El equipo quedó registrado correctamente.'
        );

        $this->section = 'inventario';
        $this->resetPage();
    }

    public function editEquipo(int $id): void
    {
        $equipo = EquipoElectronico::query()->findOrFail($id);

        $this->authorize('update', $equipo);

        $this->equipoId = $equipo->id;
        $this->obra_id = $equipo->obra_id;
        $this->act_ina = match (mb_strtolower($equipo->act_ina)) {
            'activo' => 'activo',
            'inactivo' => 'inactivo',
            default => $equipo->act_ina,
        };
        $this->marca = $equipo->marca;
        $this->modelo = $equipo->modelo;
        $this->no_serie = $equipo->no_serie;
        $this->procesador = $equipo->procesador;
        $this->color = $equipo->color;
        $this->hd = $equipo->hd;
        $this->ram = $equipo->ram;
        $this->os = $equipo->os;
        $this->fecha_alta = $equipo->fecha_alta->format('Y-m-d');
        $this->foto = null;
        $this->fotoActual = $equipo->foto;
        $this->costos = (string) $equipo->costos;
        $this->tipo_dispositivo = $equipo->tipo_dispositivo;

        $this->section = 'nuevo-equipo';
        $this->resetValidation();
    }

    public function updateEquipo(): void
    {
        $equipo = EquipoElectronico::query()->findOrFail($this->equipoId);

        $this->authorize('update', $equipo);

        $data = $this->validate($this->equipoRules());
        $uploadedPhoto = $this->foto;
        unset($data['foto']);

        $oldPhotoPath = $equipo->foto;
        $newPhotoPath = null;

        try {
            if ($uploadedPhoto) {
                $newPhotoPath = $uploadedPhoto->store('equipos/fotos', 'public');

                if (! is_string($newPhotoPath)) {
                    throw new RuntimeException('No se pudo guardar la fotografía del equipo.');
                }
            }

            $data['foto'] = $newPhotoPath ?? $oldPhotoPath;

            DB::transaction(function () use ($equipo, $data): void {
                if (! $equipo->update($data)) {
                    throw new RuntimeException('No se pudo actualizar el equipo.');
                }
            });
        } catch (Throwable $exception) {
            if ($newPhotoPath !== null) {
                Storage::disk('public')->delete($newPhotoPath);
            }

            throw $exception;
        }

        if (
            $newPhotoPath !== null
            && $oldPhotoPath !== null
            && str_starts_with($oldPhotoPath, 'equipos/fotos/')
        ) {
            Storage::disk('public')->delete($oldPhotoPath);
        }

        $this->resetEquipoForm();

        session()->flash(
            'success',
            'El equipo quedó actualizado correctamente.'
        );

        $this->section = 'inventario';
    }

    public function deleteEquipo(int $id): void
    {
        $equipo = EquipoElectronico::query()->findOrFail($id);

        $this->authorize('delete', $equipo);

        if (
            $equipo->asignaciones()
                ->whereNull('fecha_baja')
                ->exists()
        ) {
            $this->addError(
                'equipo',
                'No puedes eliminar un equipo que continúa asignado.'
            );

            return;
        }

        $equipo->delete();

        session()->flash(
            'success',
            'El equipo quedó dado de baja.'
        );
    }

    private function resetEquipoForm(): void
    {
        $this->reset([
            'equipoId',
            'obra_id',
            'act_ina',
            'marca',
            'modelo',
            'no_serie',
            'procesador',
            'color',
            'hd',
            'ram',
            'os',
            'foto',
            'fotoActual',
            'costos',
            'tipo_dispositivo',
        ]);

        $this->fecha_alta = now()->toDateString();
        $this->resetValidation();
    }

    public function saveIncidenciaPatrimonial(): void
    {
        $this->authorize('create', IncidenciaEquipoElectronico::class);

        $data = $this->validate([
            'incidencia_equipo_electronico_id' => [
                'required',
                'integer',
                Rule::exists('equipos_electronicos', 'id')
                    ->whereNull('deleted_at'),
            ],
            'incidencia_tipo' => [
                'required',
                Rule::in(['robo', 'extravío']),
            ],
            'incidencia_fecha' => ['required', 'date'],
            'incidencia_observaciones' => ['nullable', 'string', 'max:5000'],
        ]);

        $equipo = EquipoElectronico::query()
            ->findOrFail($data['incidencia_equipo_electronico_id']);

        $this->authorize('view', $equipo);

        IncidenciaEquipoElectronico::query()->create([
            'equipo_electronico_id' => $equipo->id,
            'tipo' => $data['incidencia_tipo'],
            'fecha' => $data['incidencia_fecha'],
            'observaciones' => $data['incidencia_observaciones'],
        ]);

        $this->resetIncidenciaForm();
        $this->resetPage('incidenciasPage');
        $this->resetValidation();

        session()->flash(
            'success',
            'El robo o extravío quedó registrado correctamente.'
        );
    }

    private function resetIncidenciaForm(): void
    {
        $this->reset([
            'incidencia_equipo_electronico_id',
            'incidencia_tipo',
            'incidencia_observaciones',
        ]);

        $this->incidencia_fecha = now()->toDateString();
    }

    /*
    |--------------------------------------------------------------------------
    | Asignaciones
    |--------------------------------------------------------------------------
    */

    public function saveAsignacion(): void
    {
        $this->authorize('create', EquipoAsignado::class);

        $data = $this->validate([
            'equipo_electronico_id' => [
                'required',
                'integer',
                'exists:equipos_electronicos,id',
            ],
            'trabajador_id' => [
                'required',
                'integer',
                Rule::exists('trabajadors', 'id')
                    ->whereNull('deleted_at'),
            ],
            'asignacion_fecha_alta' => ['required', 'date'],
        ]);

        // Verificar que el trabajador tenga historial laboral vigente en este momento.
        $trabajadorElegible = HistorialTrabajador::query()
            ->where('trabajador_id', $data['trabajador_id'])
            ->latestEffective()
            ->vigente()
            ->exists();

        if (! $trabajadorElegible) {
            throw ValidationException::withMessages([
                'trabajador_id' => 'No se puede asignar equipo a un trabajador dado de baja.',
            ]);
        }

        $alreadyAssigned = EquipoAsignado::query()
            ->where(
                'equipo_electronico_id',
                $data['equipo_electronico_id']
            )
            ->whereNull('fecha_baja')
            ->exists();

        if ($alreadyAssigned) {
            $this->addError(
                'equipo_electronico_id',
                'El equipo ya tiene una asignación activa.'
            );

            return;
        }

        EquipoAsignado::query()->create([
            'equipo_electronico_id' =>
                $data['equipo_electronico_id'],

            'trabajador_id' =>
                $data['trabajador_id'],

            'fecha_alta' =>
                $data['asignacion_fecha_alta'],

            'fecha_baja' => null,
        ]);

        $this->reset([
            'equipo_electronico_id',
            'trabajador_id',
        ]);

        $this->asignacion_fecha_alta = now()->toDateString();

        session()->flash(
            'success',
            'El equipo quedó asignado correctamente.'
        );

        $this->section = 'dispositivos-usuario';
        $this->resetValidation();
    }

    public function releaseAssignment(int $id): void
    {
        $asignacion = EquipoAsignado::query()->findOrFail($id);

        $this->authorize('update', $asignacion);

        if ($asignacion->fecha_baja !== null) {
            $this->addError(
                'asignacion',
                'Esta asignación ya fue cerrada.'
            );

            return;
        }

        $asignacion->update([
            'fecha_baja' => now()->toDateString(),
        ]);

        session()->flash(
            'success',
            'El equipo quedó liberado correctamente.'
        );

        if (
            $this->returnToExpedienteWorkerId !== null
            && $asignacion->trabajador_id === $this->returnToExpedienteWorkerId
        ) {
            session()->flash('status', 'La asignación del equipo quedó actualizada.');
            redirect()->route('trabajadores.expediente', [
                'trabajador' => $this->returnToExpedienteWorkerId,
                'seccion' => 'equipo-asignado',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Fallas
    |--------------------------------------------------------------------------
    */

    public function saveFalla(): void
    {
        $this->authorize(
            'create',
            FallaEquipoElectronico::class
        );

        $data = $this->validate([
            'falla_equipo_electronico_id' => [
                'required',
                'integer',
                'exists:equipos_electronicos,id',
            ],
            'falla' => ['required', 'string', 'max:50'],
            'descripcion' => ['required', 'string'],
            'falla_fecha' => ['required', 'date'],
        ]);

        FallaEquipoElectronico::query()->create([
            'equipo_electronico_id' =>
                $data['falla_equipo_electronico_id'],

            'falla' => $data['falla'],
            'descripcion' => $data['descripcion'],
            'fecha' => $data['falla_fecha'],
        ]);

        $this->reset([
            'falla_equipo_electronico_id',
            'falla',
            'descripcion',
        ]);

        $this->falla_fecha = now()->toDateString();

        session()->flash(
            'success',
            'La falla quedó registrada correctamente.'
        );

        $this->resetValidation();
    }

    public function deleteFalla(int $id): void
    {
        $falla = FallaEquipoElectronico::query()
            ->findOrFail($id);

        $this->authorize('delete', $falla);

        $falla->delete();

        session()->flash(
            'success',
            'El registro de falla quedó eliminado.'
        );
    }

    public function beginResolveFalla(int $id): void
    {
        $falla = FallaEquipoElectronico::query()
            ->pendiente()
            ->findOrFail($id);

        $this->authorize('update', $falla);

        $this->resolvingFallaId = $falla->id;
        $this->falla_solucion = '';
        $this->falla_fecha_solucion = now()->toDateString();
        $this->resetValidation();
    }

    public function cancelResolveFalla(): void
    {
        $this->resolvingFallaId = null;
        $this->falla_solucion = '';
        $this->falla_fecha_solucion = now()->toDateString();
        $this->resetValidation();
    }

    public function resolveFalla(): void
    {
        $falla = FallaEquipoElectronico::query()
            ->pendiente()
            ->findOrFail($this->resolvingFallaId ?? 0);

        $this->authorize('update', $falla);

        $validated = $this->validate([
            'falla_solucion'      => ['required', 'string', 'max:1000'],
            'falla_fecha_solucion' => [
                'required',
                'date',
                'after_or_equal:' . $falla->fecha->toDateString(),
            ],
        ]);

        $falla->update([
            'solucionado'    => true,
            'fecha_solucion' => $validated['falla_fecha_solucion'],
            'solucion'       => $validated['falla_solucion'],
        ]);

        $this->resolvingFallaId = null;
        $this->falla_solucion = '';
        $this->falla_fecha_solucion = now()->toDateString();
        $this->resetPage('fallasPage');
        $this->resetPage('historialFallasPage');
        $this->resetValidation();

        session()->flash(
            'success',
            'La falla quedó marcada como solucionada.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Render
    |--------------------------------------------------------------------------
    */

    public function render()
    {
        $this->authorize('viewAny', EquipoElectronico::class);

        $equiposQuery = EquipoElectronico::query()
            ->with([
                'obra',
                'incidenciaPatrimonialActual',
                'asignaciones' => function ($query) {
                    $query
                        ->whereNull('fecha_baja')
                        ->with('trabajador')
                        ->latest('fecha_alta');
                },
            ])
            ->when(
                filled($this->search),
                function ($query) {
                    $search = '%' . trim($this->search) . '%';

                    $query->where(function ($query) use ($search) {
                        $query
                            ->where('tipo_dispositivo', 'like', $search)
                            ->orWhere('marca', 'like', $search)
                            ->orWhere('modelo', 'like', $search)
                            ->orWhere('no_serie', 'like', $search)
                            ->orWhereHas('obra', function ($query) use ($search) {
                                $query->where('nombre', 'like', $search);
                            })
                            ->orWhereHas('asignaciones.trabajador',function ($query) use ($search) {$query->where(function ($query) use ($search) {$query->where(
                                                'nombre',
                                                'like',
                                                $search
                                            )
                                            ->orWhere(
                                                'apellido_paterno',
                                                'like',
                                                $search
                                            )
                                            ->orWhere(
                                                'apellido_materno',
                                                'like',
                                                $search
                                            )
                                            ->orWhere(
                                                'nt',
                                                'like',
                                                $search
                                            );
                                    });
                                }
                            );
                    });
                }
            )
            ->orderBy('tipo_dispositivo')
            ->orderBy('marca')
            ->orderBy('id');

        $equipos = $equiposQuery->paginate($this->perPage);
        $equipoFotoUrls = $equipos->getCollection()->mapWithKeys(
            fn (EquipoElectronico $equipo): array => [
                $equipo->id => $this->publicPhotoUrl($equipo->foto),
            ]
        );

        $detalleEquipo = null;
        $detalleFotoUrl = null;

        if ($this->detalleEquipoId !== null) {
            $detalleEquipo = EquipoElectronico::query()
                ->with([
                    'obra',
                    'incidenciaPatrimonialActual',
                    'asignaciones' => fn ($query) => $query
                        ->with('trabajador')
                        ->latest('fecha_alta'),
                ])
                ->findOrFail($this->detalleEquipoId);

            $this->authorize('view', $detalleEquipo);
            $detalleFotoUrl = $this->publicPhotoUrl($detalleEquipo->foto);
        }

        $asignaciones = EquipoAsignado::query()
            ->with([
                'equipoElectronico',
                'trabajador',
            ])
            ->latest('fecha_alta')
            ->paginate(
                $this->perPage,
                ['*'],
                'asignacionesPage'
            );

        $fallas = FallaEquipoElectronico::query()
            ->with('equipoElectronico')
            ->pendiente()
            ->latest('fecha')
            ->paginate(
                $this->perPage,
                ['*'],
                'fallasPage'
            );

        $historialFallas = FallaEquipoElectronico::query()
            ->with([
                'equipoElectronico' => fn ($q) => $q->with([
                    'asignaciones' => fn ($q2) => $q2
                        ->whereNull('fecha_baja')
                        ->with('trabajador')
                        ->latest('fecha_alta'),
                ]),
            ])
            ->solucionada()
            ->when(
                filled($this->search) && $this->section === 'historial-fallas',
                function ($query): void {
                    $search = '%' . trim($this->search) . '%';
                    $query->where(function ($query) use ($search): void {
                        $query->where('falla', 'like', $search)
                            ->orWhereHas('equipoElectronico', function ($query) use ($search): void {
                                $query->where('tipo_dispositivo', 'like', $search)
                                    ->orWhere('marca', 'like', $search)
                                    ->orWhere('modelo', 'like', $search)
                                    ->orWhere('no_serie', 'like', $search);
                            });
                    });
                }
            )
            ->latest('fecha_solucion')
            ->latest('id')
            ->paginate(
                $this->perPage,
                ['*'],
                'historialFallasPage'
            );

        // IDs de equipos con al menos una falla pendiente (para indicador en inventario).
        $equiposConFallaPendiente = FallaEquipoElectronico::query()
            ->pendiente()
            ->pluck('equipo_electronico_id')
            ->flip();

        $incidenciasPatrimoniales = IncidenciaEquipoElectronico::query()
            ->with('equipoElectronico')
            ->latest('fecha')
            ->latest('id')
            ->paginate(
                $this->perPage,
                ['*'],
                'incidenciasPage'
            );

        $totalEquipos = EquipoElectronico::query()->count();

        $equiposAsignados = EquipoAsignado::query()
            ->whereNull('fecha_baja')
            ->distinct('equipo_electronico_id')
            ->count('equipo_electronico_id');

        return view('livewire.sistemas.inicio', [
            'equipos' => $equipos,
            'equipoFotoUrls' => $equipoFotoUrls,
            'detalleEquipo' => $detalleEquipo,
            'detalleFotoUrl' => $detalleFotoUrl,
            'fotoActualUrl' => $this->publicPhotoUrl($this->fotoActual),

            'asignaciones' => $asignaciones,

            'fallas' => $fallas,
            'historialFallas' => $historialFallas,
            'equiposConFallaPendiente' => $equiposConFallaPendiente,
            'incidenciasPatrimoniales' => $incidenciasPatrimoniales,

            'obras' => Obra::query()
                ->orderBy('nombre')
                ->get(),

            'trabajadores' => Trabajador::query()
                ->whereIn(
                    'id',
                    $this->eligibleWorkerIdsQuery()
                )
                ->orderBy('nombre')
                ->orderBy('apellido_paterno')
                ->get(),

            'selectedAssignmentWorker' => $this->section === 'asignar-equipo' && $this->trabajador_id !== null
                ? Trabajador::query()->find($this->trabajador_id)
                : null,

            'equiposDisponiblesLista' =>
                EquipoElectronico::query()
                    ->whereDoesntHave(
                        'asignaciones',
                        fn ($query) =>
                            $query->whereNull('fecha_baja')
                    )
                    ->orderBy('tipo_dispositivo')
                    ->orderBy('marca')
                    ->get(),

            'todosEquipos' =>
                EquipoElectronico::query()
                    ->orderBy('tipo_dispositivo')
                    ->orderBy('marca')
                    ->get(),

            'totalEquipos' => $totalEquipos,

            'equiposAsignados' => $equiposAsignados,

            'equiposDisponibles' => max(
                $totalEquipos - $equiposAsignados,
                0
            ),

            'totalFallas' =>
                FallaEquipoElectronico::query()->pendiente()->count(),
        ])->layout('layouts.app', [
            'title' => 'Gerencia de Sistemas',
        ]);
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

        return asset('storage/' . $path);
    }

    /**
     * Devuelve los IDs de trabajadores con historial laboral vigente
     * (activo=true, fecha_inicio <= hoy, fecha_fin >= hoy o NULL,
     * y el movimiento más reciente no es una baja).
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

    private function authorizeReports(): void
    {
        $user = auth()->user();
        $canViewReport = $user->can('viewAny', EquipoElectronico::class)
            || (
                $user->can('viewAny', EquipoAsignado::class)
                && $user->can('viewAny', Trabajador::class)
            )
            || $user->can('viewAny', FallaEquipoElectronico::class)
            || $user->can('viewAny', IncidenciaEquipoElectronico::class);

        abort_unless($canViewReport, 403);
    }
}