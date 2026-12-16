<?php

namespace App\Support\Reportes;

use App\Models\Clinico;
use App\Models\DatosEppTr;
use App\Models\Departamento;
use App\Models\EquipoAsignado;
use App\Models\EquipoElectronico;
use App\Models\EquipoSeguridad;
use App\Models\EppAsignado;
use App\Models\FallaEquipoElectronico;
use App\Models\Gerencia;
use App\Models\HistorialTrabajador;
use App\Models\Incapacidad;
use App\Models\IncidenciaEquipoElectronico;
use App\Models\InventarioEpp;
use App\Models\Obra;
use App\Models\Puesto;
use App\Models\Psicologia;
use App\Models\TipoUsuarioCh;
use App\Models\Trabajador;
use App\Models\User;
use App\Models\Vacacion;
use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ReportesService
{
    private const REPORTS = [
        'admin.usuarios' => [
            'title' => 'Usuarios registrados',
            'gerencia' => 'Admin',
            'permissions' => [],
            'date_column' => 'users.created_at',
            'date_mode' => 'range',
            'date_required' => false,
            'catalog_filter' => null,
            'columns' => ['Nombre', 'Usuario', 'Correo', 'Gerencia', 'Tipo de usuario', 'Registro'],
        ],
        'admin.usuarios-gerencia' => [
            'title' => 'Usuarios por gerencia',
            'gerencia' => 'Admin',
            'permissions' => [],
            'date_column' => 'users.created_at',
            'date_mode' => 'range',
            'date_required' => false,
            'catalog_filter' => null,
            'columns' => ['Gerencia', 'Usuarios'],
        ],
        'admin.tipos-usuario' => [
            'title' => 'Tipos de usuario',
            'gerencia' => 'Admin',
            'permissions' => [],
            'date_column' => null,
            'date_mode' => null,
            'date_required' => false,
            'catalog_filter' => null,
            'columns' => ['Tipo de usuario', 'Usuarios'],
        ],
        'reclutamiento.trabajadores' => [
            'title' => 'Trabajadores registrados',
            'gerencia' => 'Reclutamiento',
            'permissions' => [Trabajador::class],
            'date_column' => 'trabajadors.created_at',
            'date_mode' => 'range',
            'date_required' => false,
            'catalog_filter' => null,
            'columns' => ['Número de trabajador', 'Nombre completo', 'Registro'],
        ],
        'reclutamiento.trabajadores-obra' => [
            'title' => 'Trabajadores por obra',
            'gerencia' => 'Reclutamiento',
            'permissions' => [Trabajador::class, HistorialTrabajador::class, Obra::class],
            'date_column' => null,
            'date_mode' => null,
            'date_required' => false,
            'catalog_filter' => 'obra',
            'columns' => ['Número de trabajador', 'Nombre completo', 'Obra', 'Departamento', 'Puesto', 'Inicio laboral'],
        ],
        'reclutamiento.trabajadores-departamento' => [
            'title' => 'Trabajadores por departamento',
            'gerencia' => 'Reclutamiento',
            'permissions' => [Trabajador::class, HistorialTrabajador::class, Departamento::class],
            'date_column' => null,
            'date_mode' => null,
            'date_required' => false,
            'catalog_filter' => 'departamento',
            'columns' => ['Número de trabajador', 'Nombre completo', 'Departamento', 'Obra', 'Puesto', 'Inicio laboral'],
        ],
        'reclutamiento.trabajadores-puesto' => [
            'title' => 'Trabajadores por puesto',
            'gerencia' => 'Reclutamiento',
            'permissions' => [Trabajador::class, HistorialTrabajador::class, Puesto::class],
            'date_column' => null,
            'date_mode' => null,
            'date_required' => false,
            'catalog_filter' => 'puesto',
            'columns' => ['Número de trabajador', 'Nombre completo', 'Puesto', 'Departamento', 'Obra', 'Inicio laboral'],
        ],
        'seguridad.inventario-epp' => [
            'title' => 'Inventario EPP',
            'gerencia' => 'Seguridad',
            'permissions' => [InventarioEpp::class, EquipoSeguridad::class],
            'date_column' => null,
            'date_mode' => null,
            'date_required' => false,
            'catalog_filter' => null,
            'columns' => ['Equipo EPP', 'Talla', 'Existencia'],
        ],
        'seguridad.asignaciones-epp' => [
            'title' => 'Asignaciones EPP',
            'gerencia' => 'Seguridad',
            'permissions' => [EppAsignado::class, EquipoSeguridad::class, Trabajador::class],
            'date_column' => 'epp_asignados.created_at',
            'date_mode' => 'range',
            'date_required' => false,
            'catalog_filter' => null,
            'columns' => ['Número de trabajador', 'Nombre completo', 'Equipo EPP', 'Fecha de registro'],
        ],
        'seguridad.tallas-trabajadores' => [
            'title' => 'Tallas de trabajadores autorizados',
            'gerencia' => 'Seguridad',
            'permissions' => [DatosEppTr::class, Trabajador::class],
            'date_column' => null,
            'date_mode' => null,
            'date_required' => false,
            'catalog_filter' => null,
            'columns' => ['Número de trabajador', 'Nombre completo', 'Calzado', 'Overol', 'Camisa', 'Pantalón', 'Chaleco', 'Guantes'],
        ],
        'sistemas.inventario-equipos' => [
            'title' => 'Inventario de equipos',
            'gerencia' => 'Sistemas',
            'permissions' => [EquipoElectronico::class],
            'date_column' => 'fecha_alta',
            'date_mode' => 'range',
            'date_required' => false,
            'catalog_filter' => null,
            'columns' => ['Tipo', 'Marca', 'Modelo', 'Número de serie', 'Procesador', 'Color', 'Disco', 'RAM', 'Sistema operativo', 'Alta'],
        ],
        'sistemas.equipos-asignados' => [
            'title' => 'Equipos asignados',
            'gerencia' => 'Sistemas',
            'permissions' => [EquipoAsignado::class, EquipoElectronico::class, Trabajador::class],
            'date_column' => 'equipos_asignados.fecha_alta',
            'date_mode' => 'range',
            'date_required' => false,
            'catalog_filter' => null,
            'columns' => ['Número de trabajador', 'Nombre completo', 'Equipo', 'Fecha de asignación', 'Fecha de baja'],
        ],
        'sistemas.fallas' => [
            'title' => 'Historial de fallas',
            'gerencia' => 'Sistemas',
            'permissions' => [FallaEquipoElectronico::class, EquipoElectronico::class],
            'date_column' => 'fallas_equipo_electronico.fecha',
            'date_mode' => 'range',
            'date_required' => false,
            'catalog_filter' => null,
            'columns' => ['Fecha falla', 'Fecha solución', 'Falla', 'Solución aplicada', 'Equipo', 'Número de serie'],
        ],
        'sistemas.robo-extravio' => [
            'title' => 'Robo y extravío',
            'gerencia' => 'Sistemas',
            'permissions' => [IncidenciaEquipoElectronico::class, EquipoElectronico::class],
            'date_column' => 'incidencias_equipos_electronicos.fecha',
            'date_mode' => 'range',
            'date_required' => false,
            'catalog_filter' => null,
            'columns' => ['Fecha', 'Incidencia', 'Equipo', 'Número de serie'],
        ],
        'psicologia.evaluaciones' => [
            'title' => 'Evaluaciones realizadas',
            'gerencia' => 'Psicología',
            'permissions' => [Psicologia::class],
            'date_column' => null,
            'date_mode' => null,
            'date_required' => false,
            'catalog_filter' => null,
            'columns' => ['Fecha de evaluación', 'Evaluaciones'],
        ],
        'psicologia.evaluaciones-periodo' => [
            'title' => 'Evaluaciones por periodo',
            'gerencia' => 'Psicología',
            'permissions' => [Psicologia::class],
            'date_column' => 'fecha_eval',
            'date_mode' => 'range',
            'date_required' => true,
            'catalog_filter' => null,
            'columns' => ['Fecha de evaluación', 'Evaluaciones'],
        ],
        'psicologia.sin-evaluacion' => [
            'title' => 'Trabajadores sin evaluación',
            'gerencia' => 'Psicología',
            'permissions' => [Psicologia::class, Trabajador::class],
            'date_column' => null,
            'date_mode' => null,
            'date_required' => false,
            'catalog_filter' => null,
            'columns' => ['Número de trabajador', 'Nombre completo'],
        ],
        'nominas.trabajadores-activos' => [
            'title' => 'Trabajadores activos',
            'gerencia' => 'Nóminas',
            'permissions' => [Trabajador::class, HistorialTrabajador::class],
            'date_column' => null,
            'date_mode' => null,
            'date_required' => false,
            'catalog_filter' => null,
            'columns' => ['Número de trabajador', 'Nombre completo', 'Fecha de inicio', 'Fecha de fin'],
        ],
        'nominas.bajas' => [
            'title' => 'Bajas',
            'gerencia' => 'Nóminas',
            'permissions' => [Trabajador::class, HistorialTrabajador::class],
            'date_column' => 'fecha_fin',
            'date_mode' => 'range',
            'date_required' => false,
            'catalog_filter' => null,
            'columns' => ['Número de trabajador', 'Nombre completo', 'Fecha de inicio', 'Fecha de baja'],
        ],
        'nominas.incapacidades' => [
            'title' => 'Incapacidades',
            'gerencia' => 'Nóminas',
            'permissions' => [Trabajador::class, Incapacidad::class],
            'date_column' => 'fecha_inicio',
            'date_mode' => 'overlap',
            'date_required' => false,
            'catalog_filter' => null,
            'columns' => ['Número de trabajador', 'Nombre completo', 'Inicio', 'Término', 'Días', 'Estado'],
        ],
        'nominas.historial-incapacidades' => [
            'title' => 'Historial de incapacidades',
            'gerencia' => 'Nóminas',
            'permissions' => [Trabajador::class, Incapacidad::class],
            'date_column' => 'fecha_inicio',
            'date_mode' => 'overlap',
            'date_required' => false,
            'catalog_filter' => null,
            'columns' => ['Número de trabajador', 'Nombre completo', 'Inicio', 'Término', 'Días', 'Estado'],
        ],
        'laboratorio.evaluaciones' => [
            'title' => 'Evaluaciones clínicas realizadas',
            'gerencia' => 'Laboratorio',
            'permissions' => [Clinico::class],
            'date_column' => 'fecha_evaluacion',
            'date_mode' => 'range',
            'date_required' => false,
            'catalog_filter' => null,
            'columns' => ['Fecha', 'Tipo de examen', 'Evaluaciones'],
        ],
        'laboratorio.evaluaciones-periodo' => [
            'title' => 'Evaluaciones clínicas por periodo',
            'gerencia' => 'Laboratorio',
            'permissions' => [Clinico::class],
            'date_column' => 'fecha_evaluacion',
            'date_mode' => 'range',
            'date_required' => true,
            'catalog_filter' => null,
            'columns' => ['Fecha', 'Tipo de examen', 'Evaluaciones'],
        ],
        'vacaciones.registradas' => [
            'title' => 'Vacaciones registradas',
            'gerencia' => 'CH/Vacaciones',
            'permissions' => [Vacacion::class, Trabajador::class],
            'date_column' => 'fecha_inicio',
            'date_mode' => 'overlap',
            'date_required' => false,
            'catalog_filter' => null,
            'columns' => ['Folio', 'Número de trabajador', 'Nombre completo', 'Inicio', 'Fin', 'Días', 'Tipo'],
        ],
        'vacaciones.vigentes' => [
            'title' => 'Vacaciones vigentes',
            'gerencia' => 'CH/Vacaciones',
            'permissions' => [Vacacion::class, Trabajador::class],
            'date_column' => 'fecha_inicio',
            'date_mode' => 'overlap',
            'date_required' => false,
            'catalog_filter' => null,
            'columns' => ['Folio', 'Número de trabajador', 'Nombre completo', 'Inicio', 'Fin', 'Días', 'Tipo'],
        ],
        'vacaciones.historial' => [
            'title' => 'Historial de vacaciones',
            'gerencia' => 'CH/Vacaciones',
            'permissions' => [Vacacion::class, Trabajador::class],
            'date_column' => 'fecha_inicio',
            'date_mode' => 'overlap',
            'date_required' => false,
            'catalog_filter' => null,
            'columns' => ['Folio', 'Número de trabajador', 'Nombre completo', 'Inicio', 'Fin', 'Días', 'Tipo'],
        ],
    ];

    public function availableReports(User $user): array
    {
        return array_filter(
            self::REPORTS,
            fn (array $definition): bool => $this->userCanRead($user, $definition)
        );
    }

    public function reportDefinition(User $user, string $reportKey): array
    {
        $definition = self::REPORTS[$reportKey] ?? abort(404);
        abort_unless($this->userCanRead($user, $definition), 403);

        return $definition;
    }

    public function filterOptions(User $user, string $reportKey): Collection
    {
        $definition = $this->reportDefinition($user, $reportKey);

        return match ($definition['catalog_filter']) {
            'obra' => Obra::query()->orderBy('nombre')->get(['id', 'nombre']),
            'departamento' => Departamento::query()->orderBy('nombre')->get(['id', 'nombre']),
            'puesto' => Puesto::query()->orderBy('nombre')->get(['id', 'nombre']),
            default => collect(),
        };
    }

    public function preview(User $user, string $reportKey, array $filters): array
    {
        $definition = $this->reportDefinition($user, $reportKey);

        try {
            $validated = $this->validateFilters($definition, $filters);
        } catch (ValidationException $exception) {
            return [
                'definition' => $definition,
                'gerencia' => $definition['gerencia'],
                'generated_at' => now()->format('d/m/Y H:i'),
                'filters' => [],
                'columns' => $definition['columns'],
                'rows' => [],
                'error' => collect($exception->errors())->flatten()->first(),
            ];
        }

        return $this->makeReport($user, $reportKey, $definition, $validated);
    }

    public function build(User $user, string $reportKey, array $filters): array
    {
        $definition = $this->reportDefinition($user, $reportKey);
        $validated = $this->validateFilters($definition, $filters);

        return $this->makeReport($user, $reportKey, $definition, $validated);
    }

    private function userCanRead(User $user, array $definition): bool
    {
        if ($definition['gerencia'] === 'Admin') {
            return $user->isCentralAdmin();
        }

        if ($user->gerencia?->nombre === Gerencia::CONSULTA_GLOBAL) {
            if (in_array($definition['title'], [
                'Evaluaciones realizadas',
                'Evaluaciones por periodo',
                'Evaluaciones clínicas realizadas',
                'Evaluaciones clínicas por periodo',
            ], true)) {
                return true;
            }

            foreach ($definition['permissions'] as $model) {
                if (! $user->can('viewAny', $model)) {
                    return false;
                }
            }

            return true;
        }

        if ($user->gerencia?->nombre !== $definition['gerencia']) {
            return false;
        }

        foreach ($definition['permissions'] as $model) {
            if (! $user->can('viewAny', $model)) {
                return false;
            }
        }

        return true;
    }

    private function validateFilters(array $definition, array $filters): array
    {
        $rules = [];

        if ($definition['date_column'] !== null) {
            $dateRule = $definition['date_required']
                ? ['required', 'date_format:Y-m-d']
                : ['nullable', 'date_format:Y-m-d'];
            $rules['dateFrom'] = $dateRule;
            $rules['dateTo'] = $dateRule;
        } else {
            $rules['dateFrom'] = ['nullable', 'prohibited'];
            $rules['dateTo'] = ['nullable', 'prohibited'];
        }

        if ($definition['catalog_filter'] !== null) {
            $table = match ($definition['catalog_filter']) {
                'obra' => 'obras',
                'departamento' => 'departamentos',
                'puesto' => 'puestos',
            };
            $rules['filterId'] = [
                'nullable',
                'integer',
                Rule::exists($table, 'id'),
            ];
        } else {
            $rules['filterId'] = ['nullable', 'prohibited'];
        }

        $validator = Validator::make($filters, $rules);
        $validator->after(function ($validator) use ($definition, $filters): void {
            if (
                $definition['date_column'] !== null
                && filled($filters['dateFrom'] ?? null)
                && filled($filters['dateTo'] ?? null)
                && $filters['dateTo'] < $filters['dateFrom']
            ) {
                $validator->errors()->add('dateTo', 'La fecha final debe ser igual o posterior a la inicial.');
            }
        });

        return $validator->validate();
    }

    private function makeReport(User $user, string $reportKey, array $definition, array $filters): array
    {
        return [
            'title' => $definition['title'],
            'gerencia' => $definition['gerencia'],
            'generated_at' => now()->format('d/m/Y H:i'),
            'filters' => $this->appliedFilters($user, $reportKey, $definition, $filters),
            'columns' => $definition['columns'],
            'rows' => $this->rows($reportKey, $filters),
            'error' => null,
        ];
    }

    private function appliedFilters(User $user, string $reportKey, array $definition, array $filters): array
    {
        $applied = [];

        if ($definition['date_column'] !== null) {
            $from = $filters['dateFrom'] ?? null;
            $to = $filters['dateTo'] ?? null;

            if ($from !== null || $to !== null) {
                $applied['Periodo'] = ($from ? $this->dateLabel($from) : 'Sin límite inicial')
                    .' – '
                    .($to ? $this->dateLabel($to) : 'Sin límite final');
            }
        }

        if ($definition['catalog_filter'] !== null) {
            $options = $this->filterOptions($user, $reportKey);
            $selected = $options->firstWhere('id', $filters['filterId'] ?? null);
            $applied[ucfirst($definition['catalog_filter'])] = $selected?->nombre ?? 'Todas';
        }

        return $applied;
    }

    private function rows(string $reportKey, array $filters): array
    {
        return match ($reportKey) {
            'admin.usuarios' => $this->users($filters),
            'admin.usuarios-gerencia' => $this->usersByGerencia($filters),
            'admin.tipos-usuario' => $this->usersByType(),
            'reclutamiento.trabajadores' => $this->registeredWorkers($filters),
            'reclutamiento.trabajadores-obra' => $this->workersByHistory('obra', $filters),
            'reclutamiento.trabajadores-departamento' => $this->workersByHistory('departamento', $filters),
            'reclutamiento.trabajadores-puesto' => $this->workersByHistory('puesto', $filters),
            'seguridad.inventario-epp' => $this->eppInventory(),
            'seguridad.asignaciones-epp' => $this->eppAssignments($filters),
            'seguridad.tallas-trabajadores' => $this->workerSizes(),
            'sistemas.inventario-equipos' => $this->equipmentInventory($filters),
            'sistemas.equipos-asignados' => $this->assignedEquipment($filters),
            'sistemas.fallas' => $this->equipmentFailures($filters),
            'sistemas.robo-extravio' => $this->equipmentIncidents($filters),
            'psicologia.evaluaciones' => $this->psychologyEvaluations(),
            'psicologia.evaluaciones-periodo' => $this->psychologyEvaluations($filters),
            'psicologia.sin-evaluacion' => $this->workersWithoutPsychologyEvaluation(),
            'nominas.trabajadores-activos' => $this->payrollWorkers(false),
            'nominas.bajas' => $this->payrollWorkers(true, $filters),
            'nominas.incapacidades' => $this->incapacities(false, $filters),
            'nominas.historial-incapacidades' => $this->incapacities(true, $filters),
            'laboratorio.evaluaciones' => $this->clinicalEvaluations($filters),
            'laboratorio.evaluaciones-periodo' => $this->clinicalEvaluations($filters),
            'vacaciones.registradas' => $this->vacations('registered', $filters),
            'vacaciones.vigentes' => $this->vacations('current', $filters),
            'vacaciones.historial' => $this->vacations('history', $filters),
            default => abort(404),
        };
    }

    private function users(array $filters): array
    {
        $query = User::query()->with(['gerencia', 'tipoUsuario'])->orderBy('name')->orderBy('id');
        $this->applyDateRange($query, 'users.created_at', $filters);

        return $query->get()->map(fn (User $user): array => [
            $user->name,
            $user->usuario,
            $user->email,
            $user->gerencia?->nombre ?? '',
            $user->tipoUsuario?->nombre ?? '',
            $this->dateLabel($user->created_at),
        ])->all();
    }

    private function usersByGerencia(array $filters): array
    {
        $query = User::query()
            ->leftJoin('gerencias', 'gerencias.id', '=', 'users.gerencia_id')
            ->selectRaw("COALESCE(gerencias.nombre, 'Sin gerencia') AS gerencia, COUNT(users.id) AS total")
            ->groupBy('gerencias.nombre')
            ->orderBy('gerencia');
        $this->applyDateRange($query, 'users.created_at', $filters);

        return $query->get()->map(fn ($row): array => [
            $row->gerencia,
            (int) $row->total,
        ])->all();
    }

    private function usersByType(): array
    {
        return TipoUsuarioCh::query()
            ->withCount('usuarios')
            ->orderBy('nombre')
            ->get()
            ->map(fn (TipoUsuarioCh $type): array => [
                $type->nombre,
                (int) $type->usuarios_count,
            ])->all();
    }

    private function registeredWorkers(array $filters): array
    {
        $query = Trabajador::query()
            ->select(['id', 'nt', 'nombre', 'apellido_paterno', 'apellido_materno', 'created_at'])
            ->orderBy('apellido_paterno')
            ->orderBy('apellido_materno')
            ->orderBy('nombre')
            ->orderBy('id');
        $this->applyDateRange($query, 'trabajadors.created_at', $filters);

        return $query->get()->map(fn (Trabajador $worker): array => [
            $worker->nt,
            $this->workerName($worker),
            $this->dateLabel($worker->created_at),
        ])->all();
    }

    private function workersByHistory(string $catalog, array $filters): array
    {
        $foreignKey = $catalog.'_id';
        $query = HistorialTrabajador::query()
            ->with([
                'trabajador:id,nt,nombre,apellido_paterno,apellido_materno',
                'obra:id,nombre',
                'departamento:id,nombre',
                'puesto:id,nombre',
            ])
            ->latestEffective()
            ->vigente()
            ->whereNotNull($foreignKey)
            ->whereHas('trabajador')
            ->when(
                filled($filters['filterId'] ?? null),
                fn (Builder $builder): Builder => $builder->where($foreignKey, $filters['filterId'])
            )
            ->orderBy($foreignKey)
            ->orderBy('trabajador_id')
            ->orderBy('id');

        return $query->get()->map(function (HistorialTrabajador $history) use ($catalog): array {
            $workerValues = [
                $history->trabajador?->nt ?? '',
                $this->workerName($history->trabajador),
            ];

            $catalogValues = match ($catalog) {
                'obra' => [
                    $history->obra?->nombre ?? '',
                    $history->departamento?->nombre ?? '',
                    $history->puesto?->nombre ?? '',
                ],
                'departamento' => [
                    $history->departamento?->nombre ?? '',
                    $history->obra?->nombre ?? '',
                    $history->puesto?->nombre ?? '',
                ],
                'puesto' => [
                    $history->puesto?->nombre ?? '',
                    $history->departamento?->nombre ?? '',
                    $history->obra?->nombre ?? '',
                ],
            };

            return [
                ...$workerValues,
                ...$catalogValues,
                $this->dateLabel($history->fecha_inicio),
            ];
        })->all();
    }

    private function eppInventory(): array
    {
        return InventarioEpp::query()
            ->with('equipoSeguridad')
            ->orderBy('equipo_seguridad_id')
            ->orderBy('talla')
            ->get()
            ->map(fn (InventarioEpp $inventory): array => [
                $inventory->equipoSeguridad?->tipo_epp ?? '',
                $inventory->talla ?? '',
                $inventory->existencia,
            ])->all();
    }

    private function eppAssignments(array $filters): array
    {
        $query = EppAsignado::query()
            ->with(['trabajador', 'equipoSeguridad', 'inventarioEpp'])
            ->orderBy('id');
        $this->applyDateRange($query, 'epp_asignados.created_at', $filters);

        return $query->get()->map(fn (EppAsignado $assignment): array => [
            $assignment->trabajador?->nt ?? '',
            $this->workerName($assignment->trabajador),
            $assignment->equipoSeguridad?->tipo_epp ?? '',
            $this->dateLabel($assignment->created_at),
        ])->all();
    }

    private function workerSizes(): array
    {
        return DatosEppTr::query()
            ->with('trabajador')
            ->orderBy('trabajador_id')
            ->get()
            ->map(fn (DatosEppTr $sizes): array => [
                $sizes->trabajador?->nt ?? '',
                $this->workerName($sizes->trabajador),
                $sizes->talla_zapatos ?? '',
                $sizes->talla_overol ?? '',
                $sizes->talla_camisa ?? '',
                $sizes->talla_pantalon ?? '',
                $sizes->talla_chaleco ?? '',
                $sizes->talla_guantes ?? '',
            ])->all();
    }

    private function equipmentInventory(array $filters): array
    {
        $query = EquipoElectronico::query()
            ->orderBy('tipo_dispositivo')
            ->orderBy('marca')
            ->orderBy('id');
        $this->applyDateRange($query, 'fecha_alta', $filters);

        return $query->get()->map(fn (EquipoElectronico $equipment): array => [
            $equipment->tipo_dispositivo,
            $equipment->marca,
            $equipment->modelo,
            $equipment->no_serie,
            $equipment->procesador,
            $equipment->color,
            $equipment->hd,
            $equipment->ram,
            $equipment->os,
            $this->dateLabel($equipment->fecha_alta),
        ])->all();
    }

    private function assignedEquipment(array $filters): array
    {
        $query = EquipoAsignado::query()
            ->with(['trabajador', 'equipoElectronico'])
            ->orderByDesc('fecha_alta')
            ->orderByDesc('id');
        $this->applyDateRange($query, 'equipos_asignados.fecha_alta', $filters);

        return $query->get()->map(fn (EquipoAsignado $assignment): array => [
            $assignment->trabajador?->nt ?? '',
            $this->workerName($assignment->trabajador),
            trim(implode(' ', array_filter([
                $assignment->equipoElectronico?->tipo_dispositivo,
                $assignment->equipoElectronico?->marca,
                $assignment->equipoElectronico?->modelo,
            ]))),
            $this->dateLabel($assignment->fecha_alta),
            $this->dateLabel($assignment->fecha_baja),
        ])->all();
    }

    private function equipmentFailures(array $filters): array
    {
        $query = FallaEquipoElectronico::query()
            ->with('equipoElectronico')
            ->solucionada()
            ->orderByDesc('fecha_solucion')
            ->orderByDesc('id');
        $this->applyDateRange($query, 'fallas_equipo_electronico.fecha', $filters);

        return $query->get()->map(fn (FallaEquipoElectronico $failure): array => [
            $this->dateLabel($failure->fecha),
            $this->dateLabel($failure->fecha_solucion),
            $failure->falla,
            $failure->solucion ?? '',
            trim(implode(' ', array_filter([
                $failure->equipoElectronico?->tipo_dispositivo,
                $failure->equipoElectronico?->marca,
                $failure->equipoElectronico?->modelo,
            ]))),
            $failure->equipoElectronico?->no_serie ?? '',
        ])->all();
    }

    private function equipmentIncidents(array $filters): array
    {
        $query = IncidenciaEquipoElectronico::query()
            ->with('equipoElectronico')
            ->orderByDesc('fecha')
            ->orderByDesc('id');
        $this->applyDateRange($query, 'incidencias_equipos_electronicos.fecha', $filters);

        return $query->get()->map(fn (IncidenciaEquipoElectronico $incident): array => [
            $this->dateLabel($incident->fecha),
            $incident->tipo_label,
            trim(implode(' ', array_filter([
                $incident->equipoElectronico?->tipo_dispositivo,
                $incident->equipoElectronico?->marca,
                $incident->equipoElectronico?->modelo,
            ]))),
            $incident->equipoElectronico?->no_serie ?? '',
        ])->all();
    }

    private function psychologyEvaluations(array $filters = []): array
    {
        $query = Psicologia::query()
            ->selectRaw('fecha_eval, COUNT(*) AS total')
            ->groupBy('fecha_eval')
            ->orderByDesc('fecha_eval');

        if ($filters !== []) {
            $this->applyDateRange($query, 'fecha_eval', $filters);
        }

        return $query->get()->map(fn ($row): array => [
            $this->dateLabel($row->fecha_eval),
            (int) $row->total,
        ])->all();
    }

    private function workersWithoutPsychologyEvaluation(): array
    {
        return Trabajador::query()
            ->whereDoesntHave('evaluacionesPsicologicas')
            ->orderBy('apellido_paterno')
            ->orderBy('apellido_materno')
            ->orderBy('nombre')
            ->orderBy('id')
            ->get(['id', 'nt', 'nombre', 'apellido_paterno', 'apellido_materno'])
            ->map(fn (Trabajador $worker): array => [
                $worker->nt,
                $this->workerName($worker),
            ])->all();
    }

    private function payrollWorkers(bool $terminated, array $filters = []): array
    {
        $query = HistorialTrabajador::query()
            ->with('trabajador:id,nt,nombre,apellido_paterno,apellido_materno')
            ->select([
                'historial_trabajadores.id',
                'historial_trabajadores.trabajador_id',
                'historial_trabajadores.fecha_inicio',
                'historial_trabajadores.fecha_fin',
                'historial_trabajadores.activo',
            ])
            ->latestEffective();

        if ($terminated) {
            $query->where(function (Builder $builder): void {
                $builder->vencido()
                    ->orWhere(fn (Builder $nested): Builder => $nested->inactivo());
            });
        } else {
            $query->vigente();
        }

        if ($terminated && $filters !== []) {
            $this->applyDateRange($query, 'historial_trabajadores.fecha_fin', $filters);
        }

        $query->orderByDesc($terminated ? 'fecha_fin' : 'fecha_inicio')
            ->orderByDesc('id');

        return $query->get()->map(fn (HistorialTrabajador $history): array => [
            $history->trabajador?->nt ?? '',
            $this->workerName($history->trabajador),
            $this->dateLabel($history->fecha_inicio),
            $this->dateLabel($history->fecha_fin),
        ])->all();
    }

    private function incapacities(bool $history, array $filters): array
    {
        $query = Incapacidad::query()
            ->with('trabajador')
            ->when(
                $history,
                fn (Builder $builder): Builder => $builder->finalizada(),
                fn (Builder $builder): Builder => $builder->clasificable(),
            )
            ->orderByDesc('fecha_inicio')
            ->orderByDesc('id');

        $this->applyDateRange($query, 'fecha_inicio', $filters, 'fecha_termino');

        return $query->get()->map(fn (Incapacidad $incapacity): array => [
            $incapacity->trabajador?->nt ?? '',
            $this->workerName($incapacity->trabajador),
            $this->dateLabel($incapacity->fecha_inicio),
            $this->dateLabel($incapacity->fecha_termino),
            $incapacity->duracion_dias,
            $incapacity->estado_calculado ?? 'Pendiente',
        ])->all();
    }

    private function clinicalEvaluations(array $filters): array
    {
        $query = Clinico::query()
            ->selectRaw('fecha_evaluacion, tipo_examen, COUNT(*) AS total')
            ->groupBy('fecha_evaluacion', 'tipo_examen')
            ->orderByDesc('fecha_evaluacion')
            ->orderBy('tipo_examen');
        $this->applyDateRange($query, 'fecha_evaluacion', $filters);

        return $query->get()->map(fn ($row): array => [
            $this->dateLabel($row->fecha_evaluacion),
            $row->tipo_examen,
            (int) $row->total,
        ])->all();
    }

    private function vacations(string $scope, array $filters): array
    {
        $query = Vacacion::query()
            ->with('trabajador')
            ->when(
                $scope === 'current',
                fn (Builder $builder): Builder => $builder->enCurso(),
                fn (Builder $builder): Builder => $builder,
            )
            ->when(
                $scope === 'history',
                fn (Builder $builder): Builder => $builder->historicas(),
            )
            ->orderByDesc('fecha_inicio')
            ->orderByDesc('id');

        $this->applyDateRange($query, 'fecha_inicio', $filters, 'fecha_fin');

        return $query->get()->map(fn (Vacacion $vacation): array => [
            $vacation->folio,
            $vacation->trabajador?->nt ?? '',
            $this->workerName($vacation->trabajador),
            $this->dateLabel($vacation->fecha_inicio),
            $this->dateLabel($vacation->fecha_fin),
            $vacation->dias,
            $vacation->tipo,
        ])->all();
    }

    private function applyDateRange(
        Builder $query,
        string $startColumn,
        array $filters,
        ?string $endColumn = null,
    ): Builder {
        $from = $filters['dateFrom'] ?? null;
        $to = $filters['dateTo'] ?? null;

        if ($endColumn !== null) {
            if ($from !== null) {
                $query->whereDate($endColumn, '>=', $from);
            }

            if ($to !== null) {
                $query->whereDate($startColumn, '<=', $to);
            }

            return $query;
        }

        if ($from !== null) {
            $query->whereDate($startColumn, '>=', $from);
        }

        if ($to !== null) {
            $query->whereDate($startColumn, '<=', $to);
        }

        return $query;
    }

    private function workerName(?Trabajador $worker): string
    {
        if ($worker === null) {
            return '';
        }

        return trim(implode(' ', array_filter([
            $worker->nombre,
            $worker->apellido_paterno,
            $worker->apellido_materno,
        ])));
    }

    private function dateLabel(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        return $value instanceof DateTimeInterface
            ? $value->format('d/m/Y')
            : Carbon::parse($value)->format('d/m/Y');
    }
}
