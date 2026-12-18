<?php

namespace App\Livewire\ConsultaGlobal;

use App\Models\Clinico;
use App\Models\ContactoEmergencia;
use App\Models\Contrato;
use App\Models\Curso;
use App\Models\DatosEppTr;
use App\Models\DependienteFamiliar;
use App\Models\Domicilio;
use App\Models\EquipoAsignado;
use App\Models\Escolaridad;
use App\Models\EppAsignado;
use App\Models\Gerencia;
use App\Models\HistorialTrabajador;
use App\Models\Incapacidad;
use App\Models\InformacionPersonal;
use App\Models\MovimientoAfiliatorio;
use App\Models\Psicologia;
use App\Models\Sancion;
use App\Models\Trabajador;
use App\Models\Vacacion;
use DateTimeInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Expediente extends Component
{
    use AuthorizesRequests;
    use WithPagination;

    public Trabajador $trabajador;

    #[Url(as: 'seccion', except: 'datos-generales')]
    public string $section = 'datos-generales';

    #[Url(as: 'evaluacion', except: null)]
    public ?int $selectedClinicalEvaluationId = null;

    public ?int $selectedPsychologicalEvaluationId = null;

    public function mount(Trabajador $trabajador): void
    {
        $this->trabajador = $trabajador;
        $this->authorizeConsultaGlobal();
        $this->authorize('view', $trabajador);
        $this->authorizeCurrentSection();
    }

    public function selectSection(string $section): void
    {
        $this->authorizeConsultaGlobal();
        abort_unless(isset($this->sectionDefinitions()[$section]), 404);
        $this->authorizeSection($section);

        $this->section = $section;
        if ($section !== 'evaluaciones-clinicas') {
            $this->selectedClinicalEvaluationId = null;
        }
        if ($section !== 'evaluaciones-psicologicas') {
            $this->selectedPsychologicalEvaluationId = null;
        }
        $this->resetPage();
    }

    public function openClinicalEvaluation(int $evaluationId): void
    {
        $this->authorizeConsultaGlobal();
        $this->authorizeSection('evaluaciones-clinicas');

        $evaluation = $this->trabajador->evaluacionesClinicas()->findOrFail($evaluationId);
        $this->authorize('view', $evaluation);

        $this->section = 'evaluaciones-clinicas';
        $this->selectedClinicalEvaluationId = $evaluation->id;
    }

    public function closeClinicalEvaluation(): void
    {
        $this->authorizeConsultaGlobal();
        $this->selectedClinicalEvaluationId = null;
    }

    public function openPsychologicalEvaluation(int $evaluationId): void
    {
        $this->authorizeConsultaGlobal();
        $this->authorizeSection('evaluaciones-psicologicas');

        $evaluation = $this->trabajador->evaluacionesPsicologicas()->findOrFail($evaluationId);
        $this->authorize('view', $evaluation);

        $this->section = 'evaluaciones-psicologicas';
        $this->selectedPsychologicalEvaluationId = $evaluation->id;
    }

    public function closePsychologicalEvaluation(): void
    {
        $this->authorizeConsultaGlobal();
        $this->selectedPsychologicalEvaluationId = null;
    }

    public function render(): View
    {
        $this->authorizeConsultaGlobal();
        $this->authorize('view', $this->trabajador);
        $this->authorizeCurrentSection();

        $definitions = $this->sectionDefinitions();
        $definition = $definitions[$this->section];
        $sections = array_filter(
            $definitions,
            fn (array $section, string $key): bool => $this->canViewSection($key),
            ARRAY_FILTER_USE_BOTH,
        );
        $user = auth()->user();
        $canViewPersonalData = $user->canAccess('datos_personales', 'view');
        $canViewSalary = $user->can('viewAny', HistorialTrabajador::class);
        $canViewEmploymentStatus = $user->can('viewAny', HistorialTrabajador::class);
        $canViewIncapacities = $user->can('viewAny', Incapacidad::class);

        $currentHistory = $canViewEmploymentStatus
            ? $this->currentEmploymentHistory($canViewSalary)
            : null;
        $photoUrl = $canViewPersonalData
            ? $this->publicPhotoUrl($this->trabajador->foto_path)
            : null;
        $details = [];
        $records = null;
        $recordColumns = $definition['columns'];
        if ($this->section === 'movimientos-afiliatorios'
            && ! $user->can('viewAny', HistorialTrabajador::class)) {
            unset($recordColumns['Salario']);
        }

        if ($this->section === 'datos-generales') {
            $this->trabajador->loadMissing('empresa');
            $details = [
                'Número de trabajador' => $this->trabajador->nt,
                'Nombre completo' => trim(implode(' ', array_filter([
                    $this->trabajador->nombre,
                    $this->trabajador->apellido_paterno,
                    $this->trabajador->apellido_materno,
                ]))),
                'Empresa' => $this->trabajador->empresa?->razon_social ?? 'No registrada',
                'RFC de empresa' => $this->trabajador->empresa?->rfc ?? 'No registrada',
                'Domicilio fiscal' => $this->trabajador->empresa?->dom_fiscal ?? 'No registrada',
            ];
            if ($canViewPersonalData) {
                $this->trabajador->loadMissing('tipoSangre');
                $details = array_merge($details, [
                    'Sexo' => $this->trabajador->sexo,
                    'Fecha de nacimiento' => $this->trabajador->fecha_nacimiento,
                    'CURP' => $this->trabajador->curp,
                    'RFC' => $this->trabajador->rfc,
                    'NSS' => $this->trabajador->nss,
                    'Lugar de nacimiento' => $this->trabajador->lugar_nacimiento,
                    'Tipo de sangre' => $this->trabajador->tipoSangre?->nombre,
                ]);
            }
        } elseif (in_array($this->section, ['informacion-personal', 'domicilio'], true)) {
            $record = $this->trabajador->{$definition['relation']}()
                ->with($definition['with'])
                ->first();
            $details = $record
                ? collect($recordColumns)
                    ->mapWithKeys(fn (string $field, string $label): array => [$label => data_get($record, $field)])
                    ->all()
                : [];
        } else {
            $relation = $this->trabajador->{$definition['relation']}();
            if ($definition['with'] !== []) {
                $relation->with($definition['with']);
            }

            if ($this->section === 'incapacidades') {
                $relation->clasificable()
                    ->orderByDesc('fecha_inicio')
                    ->orderByDesc('id');
                $records = $relation->paginate(10);
            } elseif ($this->section === 'historial-laboral') {
                $relation->orderByDesc('fecha_inicio')->orderByDesc('id');
                if (! $canViewSalary) {
                    unset($recordColumns['Salario base'], $recordColumns['Salario diario']);
                }
                $records = $relation->get();
            } elseif ($this->section === 'movimientos-afiliatorios') {
                $relation->orderByDesc('fecha_movimiento')->orderByDesc('id');
                $records = $relation->paginate(10);
            } else {
                $relation->orderByDesc('id');
                $records = $relation->paginate(10);
            }
        }

        $clinicalEvaluation = $this->selectedClinicalEvaluation();
        $psychologicalEvaluation = $this->selectedPsychologicalEvaluation();

        return view('livewire.consulta-global.expediente', [
            'sections' => $sections,
            'activeSection' => $definition,
            'details' => $details,
            'records' => $records,
            'recordColumns' => $recordColumns,
            'currentHistory' => $currentHistory,
            'availability' => $canViewEmploymentStatus
                && $canViewIncapacities
                ? $this->trabajador->disponibilidadLaboral()
                : null,
            'photoUrl' => $photoUrl,
            'canViewPersonalData' => $canViewPersonalData,
            'canViewEmploymentStatus' => $canViewEmploymentStatus,
            'canViewSalary' => $canViewSalary,
            'clinicalEvaluation' => $clinicalEvaluation,
            'clinicalEvaluationGroups' => $clinicalEvaluation
                ? $this->clinicalEvaluationFieldGroups($clinicalEvaluation)
                : [],
            'psychologicalEvaluation' => $psychologicalEvaluation,
            'psychologicalEvaluationGroups' => $psychologicalEvaluation
                ? $this->psychologicalEvaluationFieldGroups($psychologicalEvaluation)
                : [],
            'eppSizeProfile' => $this->section === 'epp-asignado'
                && $user->can('viewAny', DatosEppTr::class)
                    ? $this->trabajador->datosEppTr
                    : null,
        ])->layout('layouts.app', ['title' => 'Expediente | Consulta Global']);
    }

    public function formatValue(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        if ($value instanceof DateTimeInterface) {
            return $value->format('d/m/Y');
        }

        if (is_bool($value)) {
            return $value ? 'Sí' : 'No';
        }

        if (is_string($value) && in_array(mb_strtolower($value), ['si', 'sí', 'no'], true)) {
            return mb_strtolower($value) === 'no' ? 'No' : 'Sí';
        }

        return (string) $value;
    }

    private function currentEmploymentHistory(bool $canViewSalary): ?HistorialTrabajador
    {
        $columns = [
            'id',
            'trabajador_id',
            'departamento_id',
            'obra_id',
            'puesto_id',
            'gerencia_id',
            'gerencia_trabajador_id',
            'fecha_inicio',
            'fecha_fin',
            'activo',
            'correo_laboral',
            'registro_patronal',
        ];
        if ($canViewSalary) {
            $columns[] = 'salario_base';
            $columns[] = 'salario_diario';
        }

        $query = fn () => $this->trabajador->historialLaboral()
            ->select($columns)
            ->with(['departamento', 'gerenciaTrabajador', 'gerencia', 'obra', 'puesto']);

        return $query()->latestEffective()->first()
            ?? $query()->orderByDesc('fecha_inicio')->orderByDesc('id')->first();
    }

    private function publicPhotoUrl(?string $path): ?string
    {
        if (! filled($path)) {
            return null;
        }

        $normalizedPath = ltrim(str_replace('\\', '/', trim($path)), '/');

        if (str_starts_with($normalizedPath, 'public/storage/')) {
            $normalizedPath = substr($normalizedPath, strlen('public/storage/'));
        } elseif (str_starts_with($normalizedPath, 'storage/')) {
            $normalizedPath = substr($normalizedPath, strlen('storage/'));
        }

        if (! filled($normalizedPath) || ! Storage::disk('public')->exists($normalizedPath)) {
            return null;
        }

        return asset('storage/'.$normalizedPath);
    }

    private function authorizeCurrentSection(): void
    {
        abort_unless(isset($this->sectionDefinitions()[$this->section]), 404);
        $this->authorizeSection($this->section);
    }

    private function authorizeSection(string $section): void
    {
        $definition = $this->sectionDefinitions()[$section] ?? null;
        abort_unless($definition !== null, 404);

        if ($section === 'datos-generales') {
            $this->authorize('view', $this->trabajador);

            return;
        }

        $this->authorize('viewAny', $definition['model']);
    }

    private function canViewSection(string $section): bool
    {
        if ($section === 'datos-generales') {
            return auth()->user()->can('view', $this->trabajador);
        }

        return auth()->user()->can('viewAny', $this->sectionDefinitions()[$section]['model']);
    }

    private function selectedClinicalEvaluation(): ?Clinico
    {
        if ($this->section !== 'evaluaciones-clinicas' || $this->selectedClinicalEvaluationId === null) {
            return null;
        }

        $evaluation = $this->trabajador->evaluacionesClinicas()
            ->findOrFail($this->selectedClinicalEvaluationId);
        $this->authorize('view', $evaluation);

        return $evaluation;
    }

    private function selectedPsychologicalEvaluation(): ?Psicologia
    {
        if (
            $this->section !== 'evaluaciones-psicologicas'
            || $this->selectedPsychologicalEvaluationId === null
        ) {
            return null;
        }

        $evaluation = $this->trabajador->evaluacionesPsicologicas()
            ->findOrFail($this->selectedPsychologicalEvaluationId);
        $this->authorize('view', $evaluation);

        return $evaluation;
    }

    private function psychologicalEvaluationFieldGroups(Psicologia $evaluation): array
    {
        return [
            'Datos del registro' => [
                'ID de evaluación' => $evaluation->id,
                'Fecha de evaluación' => $evaluation->fecha_eval?->format('d/m/Y'),
                'Fecha de registro' => $evaluation->created_at?->format('d/m/Y H:i:s'),
                'Última actualización' => $evaluation->updated_at?->format('d/m/Y H:i:s'),
            ],
            'Resultados registrados' => [
                'Inteligencia' => $evaluation->inteligencia,
                'Niveles DA' => $evaluation->niveles_da,
                'Personalidad' => $evaluation->personalidad,
                'Competencias' => $evaluation->competencias,
                'Niveles DAN' => $evaluation->niveles_dan,
                'Comportamiento' => $evaluation->comportamiento,
            ],
        ];
    }

    private function clinicalEvaluationFieldGroups(Clinico $evaluation): array
    {
        $groups = [
            'Datos de evaluación' => [
                'Tipo de examen' => 'tipo_examen',
                'Fecha de evaluación' => 'fecha_evaluacion',
            ],
            'Mediciones registradas' => [
                'Peso' => 'peso',
                'Talla' => 'talla',
                'IMC' => 'imc',
                'TAS' => 'tas',
                'TAD' => 'tad',
            ],
            'Resultados de laboratorio registrados' => [
                'Glucosa' => 'glucosa',
                'Colesterol' => 'colesterol',
                'Triglicéridos' => 'trigliceridos',
                'Urea' => 'urea',
                'Hemoglobina' => 'hemoglobina',
            ],
            'Indicadores y datos registrados' => [
                'Usa lentes' => 'usa_lentes',
                'Disminución visual' => 'disminucion_visual',
                'Alergias' => 'alergias',
                'Tipo de alergias' => 'tipo_alergias',
                'Caso especial' => 'caso_especial',
                'Descripción del caso (indicador)' => 'descripcion_caso',
            ],
            'Aptitudes registradas' => [
                'Apto TA' => 'apto_ta',
                'Apto ER' => 'apto_er',
                'Apto EC' => 'apto_ec',
                'Apto CM' => 'apto_cm',
                'Apto V' => 'apto_v',
                'Apto CS' => 'apto_cs',
            ],
            'Estudios y descripción registrados' => [
                'Radiografía' => 'radiografia',
                'Descripción' => 'descripcion',
            ],
        ];

        return collect($groups)
            ->map(fn (array $fields): array => collect($fields)
                ->mapWithKeys(fn (string $field, string $label): array => [$label => $evaluation->{$field}])
                ->all())
            ->all();
    }

    private function sectionDefinitions(): array
    {
        return [
            'datos-generales' => [
                'label' => 'Datos generales',
                'model' => Trabajador::class,
                'relation' => null,
                'columns' => [],
                'with' => [],
            ],
            'informacion-personal' => [
                'label' => 'Información personal',
                'model' => InformacionPersonal::class,
                'relation' => 'informacionPersonal',
                'columns' => [
                    'Estado civil' => 'estadoCivil.nombre',
                    'Cónyuge' => 'nombre_conyuge',
                    'Celular' => 'celular',
                    'Teléfono' => 'telefono',
                    'Correo personal' => 'correo',
                    'Licencia de conducir' => 'licencia_conducir',
                    'Tipo de licencia' => 'tipo_licencia',
                ],
                'with' => ['estadoCivil'],
            ],
            'domicilio' => [
                'label' => 'Domicilio',
                'model' => Domicilio::class,
                'relation' => 'domicilio',
                'columns' => [
                    'Dirección' => 'direccion',
                    'Colonia' => 'colonia',
                    'Municipio' => 'municipio',
                    'Código postal' => 'cp',
                ],
                'with' => [],
            ],
            'contactos-emergencia' => [
                'label' => 'Contactos de emergencia',
                'model' => ContactoEmergencia::class,
                'relation' => 'contactosEmergencia',
                'columns' => [
                    'Parentesco' => 'parentesco.nombre',
                    'Nombre' => 'emergencia_c',
                    'Teléfono' => 'telefono_emergencia',
                ],
                'with' => ['parentesco'],
            ],
            'escolaridad' => [
                'label' => 'Escolaridad',
                'model' => Escolaridad::class,
                'relation' => 'escolaridades',
                'columns' => [
                    'Escolaridad' => 'escolaridad',
                    'Profesión' => 'profesion',
                    'Documento de profesión' => 'doc_profecion',
                    'Matrícula / cédula' => 'matricula_cp',
                    'Estudia actualmente' => 'estudia',
                    'Qué estudia' => 'estudia_algo',
                    'Becas escolares' => 'becas_escolares',
                    'Grado escolar' => 'grado_escolar',
                ],
                'with' => [],
            ],
            'dependientes-familiares' => [
                'label' => 'Dependientes familiares',
                'model' => DependienteFamiliar::class,
                'relation' => 'dependientesFamiliares',
                'columns' => [
                    'Parentesco' => 'parentesco.nombre',
                    'Nombre' => 'nombre',
                    'Apellido paterno' => 'apellido_paterno',
                    'Apellido materno' => 'apellido_materno',
                    'Sexo' => 'sexo',
                    'CURP' => 'curp',
                    'Beneficiario' => 'es_beneficiario',
                ],
                'with' => ['parentesco'],
            ],
            'historial-laboral' => [
                'label' => 'Historial laboral',
                'model' => HistorialTrabajador::class,
                'relation' => 'historialLaboral',
                'columns' => [
                    'Gerencia organizacional' => 'gerenciaTrabajador.nombre',
                    'Departamento' => 'departamento.nombre',
                    'Puesto' => 'puesto.nombre',
                    'Obra' => 'obra.nombre',
                    'Fecha de inicio' => 'fecha_inicio',
                    'Fecha de fin' => 'fecha_fin',
                    'Salario base' => 'salario_base',
                    'Salario diario' => 'salario_diario',
                    'Registro patronal' => 'registro_patronal',
                    'Activo almacenado' => 'activo',
                    'Correo laboral' => 'correo_laboral',
                    'Vigencia calculada' => 'estado_vigencia',
                ],
                'with' => ['gerenciaTrabajador', 'gerencia', 'departamento', 'puesto', 'obra'],
            ],
            'contratos' => [
                'label' => 'Contratos',
                'model' => Contrato::class,
                'relation' => 'contratos',
                'columns' => [
                    'Tipo' => 'tipo',
                    'Inicio' => 'fecha_inicio',
                    'Término' => 'fecha_termino',
                    'Vigencia' => 'estado_vigencia',
                ],
                'with' => [],
            ],
            'movimientos-afiliatorios' => [
                'label' => 'Movimientos afiliatorios',
                'model' => MovimientoAfiliatorio::class,
                'relation' => 'movimientosAfiliatorios',
                'columns' => [
                    'Fecha' => 'fecha_movimiento',
                    'Tipo' => 'tipo',
                    'Empresa' => 'empresa.razon_social',
                    'RFC' => 'empresa.rfc',
                    'Registro patronal' => 'registro_patronal',
                    'Salario' => 'salario',
                    'Observaciones' => 'observaciones',
                ],
                'with' => ['empresa'],
            ],
            'vacaciones' => [
                'label' => 'Vacaciones',
                'model' => Vacacion::class,
                'relation' => 'vacaciones',
                'columns' => [
                    'Folio' => 'folio',
                    'Tipo' => 'tipo',
                    'Inicio' => 'fecha_inicio',
                    'Fin' => 'fecha_fin',
                    'Días' => 'dias',
                    'Estado' => 'estado_vigencia',
                ],
                'with' => [],
            ],
            'incapacidades' => [
                'label' => 'Incapacidades',
                'model' => Incapacidad::class,
                'relation' => 'incapacidades',
                'columns' => [
                    'Tipo' => 'tipo',
                    'Inicio' => 'fecha_inicio',
                    'Término' => 'fecha_termino',
                    'Duración' => 'duracion_dias',
                    'Estado' => 'estado_calculado',
                ],
                'with' => [],
            ],
            'cursos' => [
                'label' => 'Cursos',
                'model' => Curso::class,
                'relation' => 'cursos',
                'columns' => [
                    'Sección' => 'seccion',
                    'Tipo' => 'tipo',
                    'Curso' => 'tema',
                    'Instructor' => 'instructor',
                    'Constancia' => 'constancia_path',
                ],
                'with' => [],
            ],
            'sanciones' => [
                'label' => 'Sanciones',
                'model' => Sancion::class,
                'relation' => 'sanciones',
                'columns' => [
                    'Fecha' => 'fecha',
                    'Tipo' => 'tipo',
                    'Motivo' => 'motivo',
                    'Adjunto' => 'adjunto',
                ],
                'with' => [],
            ],
            'evaluaciones-clinicas' => [
                'label' => 'Evaluaciones clínicas',
                'model' => Clinico::class,
                'relation' => 'evaluacionesClinicas',
                'columns' => [
                    'Fecha de evaluación' => 'fecha_evaluacion',
                    'Tipo de examen' => 'tipo_examen',
                ],
                'with' => [],
            ],
            'evaluaciones-psicologicas' => [
                'label' => 'Evaluaciones psicológicas',
                'model' => Psicologia::class,
                'relation' => 'evaluacionesPsicologicas',
                'columns' => [
                    'Fecha de evaluación' => 'fecha_eval',
                ],
                'with' => [],
            ],
            'equipo-asignado' => [
                'label' => 'Equipo asignado',
                'model' => EquipoAsignado::class,
                'relation' => 'asignacionesEquipo',
                'columns' => [
                    'Dispositivo' => 'equipoElectronico.tipo_dispositivo',
                    'Marca' => 'equipoElectronico.marca',
                    'Modelo' => 'equipoElectronico.modelo',
                    'Asignación' => 'fecha_alta',
                    'Devolución' => 'fecha_baja',
                ],
                'with' => ['equipoElectronico'],
            ],
            'epp-asignado' => [
                'label' => 'EPP asignado',
                'model' => EppAsignado::class,
                'relation' => 'asignacionesEpp',
                'columns' => [
                    'Equipo' => 'equipoSeguridad.tipo_epp',
                    'Talla' => 'inventarioEpp.talla',
                    'Fecha de entrega' => 'created_at',
                ],
                'with' => ['equipoSeguridad', 'inventarioEpp'],
            ],
        ];
    }

    private function authorizeConsultaGlobal(): void
    {
        $user = auth()->user();
        abort_unless(
            $user !== null
            && $user->gerencia?->nombre === Gerencia::CONSULTA_GLOBAL
            && $user->tipoUsuario?->nombre === \App\Models\User::TIPO_CONSULTA,
            403,
        );
    }
}
