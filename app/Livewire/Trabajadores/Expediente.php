<?php

namespace App\Livewire\Trabajadores;

use App\Models\Clinico;
use App\Models\ContactoEmergencia;
use App\Models\Contrato;
use App\Models\Curso;
use App\Models\DatosEppTr;
use App\Models\DependienteFamiliar;
use App\Models\Domicilio;
use App\Models\EquipoAsignado;
use App\Models\EppAsignado;
use App\Models\Escolaridad;
use App\Models\HistorialTrabajador;
use App\Models\Incapacidad;
use App\Models\InformacionPersonal;
use App\Models\Parentesco;
use App\Models\Psicologia;
use App\Models\Sancion;
use App\Models\EstadoCivil;
use App\Models\TipoSangre;
use App\Models\Trabajador;
use App\Models\Vacacion;
use App\Support\IncapacidadStatistics;
use DateTimeInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use RuntimeException;
use Throwable;

class Expediente extends Component
{
    private const ORIGIN_ROUTES = [
        'reclutamiento' => ['route' => 'reclutamiento.inicio', 'label' => 'Regresar a Reclutamiento'],
        'psicologia' => ['route' => 'psicologia.inicio', 'label' => 'Regresar a Psicología'],
        'seguridad' => ['route' => 'seguridad.inicio', 'label' => 'Regresar a Seguridad'],
        'nominas' => ['route' => 'nominas.inicio', 'label' => 'Regresar a Nóminas'],
        'sistemas' => ['route' => 'sistemas.inicio', 'label' => 'Regresar a Sistemas'],
        'laboratorio' => ['route' => 'laboratorio.inicio', 'label' => 'Regresar a Laboratorio'],
        'vacaciones' => ['route' => 'vacaciones.inicio', 'label' => 'Regresar a CH/Vacaciones'],
    ];

    use WithFileUploads;
    use WithPagination;

    public Trabajador $trabajador;

    public string $origin = '';

    #[Url(as: 'seccion', except: 'datos-generales')]
    public string $section = 'datos-generales';

    #[Url(as: 'evaluacion', except: null)]
    public ?int $selectedClinicalEvaluationId = null;

    public ?int $selectedPsychologicalEvaluationId = null;

    public bool $editingInformation = false;

    public ?string $editingRelatedSection = null;

    public ?int $editingRelatedRecordId = null;

    public array $relatedForm = [];

    public array $editForm = [
        'nt' => '',
        'nombre' => '',
        'apellido_paterno' => '',
        'apellido_materno' => '',
        'sexo' => '',
        'nss' => '',
        'curp' => '',
        'rfc' => '',
        'fecha_nacimiento' => '',
        'lugar_nacimiento' => '',
        'tipo_sangre_id' => '',
        'estado_civil_id' => '',
        'nombre_conyuge' => '',
        'celular' => '',
        'telefono' => '',
        'correo' => '',
        'licencia_conducir' => false,
        'tipo_licencia' => '',
        'direccion' => '',
        'colonia' => '',
        'municipio' => '',
        'cp' => '',
    ];

    public $editPhoto = null;

    public function mount(Trabajador $trabajador): void
    {
        $this->trabajador = $trabajador;
        $requestedOrigin = request()->query('origen');
        $this->origin = is_string($requestedOrigin) && isset(self::ORIGIN_ROUTES[$requestedOrigin])
            ? $requestedOrigin
            : '';
        $this->authorize('view', $trabajador);
        $this->authorizeCurrentSection();
        $this->loadAuthorizedRelations();
    }

    public function selectSection(string $section): void
    {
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
        $this->authorizeSection('evaluaciones-clinicas');

        $evaluation = $this->trabajador->evaluacionesClinicas()->findOrFail($evaluationId);
        $this->authorize('view', $evaluation);

        $this->section = 'evaluaciones-clinicas';
        $this->selectedClinicalEvaluationId = $evaluation->id;
    }

    public function closeClinicalEvaluation(): void
    {
        $this->selectedClinicalEvaluationId = null;
    }

    public function openPsychologicalEvaluation(int $evaluationId): void
    {
        $this->authorizeSection('evaluaciones-psicologicas');

        $evaluation = $this->trabajador->evaluacionesPsicologicas()
            ->findOrFail($evaluationId);
        $this->authorize('view', $evaluation);

        $this->section = 'evaluaciones-psicologicas';
        $this->selectedPsychologicalEvaluationId = $evaluation->id;
    }

    public function closePsychologicalEvaluation(): void
    {
        $this->selectedPsychologicalEvaluationId = null;
    }

    public function editRecord(int $recordId)
    {
        $routes = [
            'historial-laboral' => 'trabajadores.historial-laboral',
            'incapacidades' => 'nominas.inicio',
            'vacaciones' => 'vacaciones.inicio',
            'evaluaciones-clinicas' => 'laboratorio.inicio',
            'evaluaciones-psicologicas' => 'psicologia.inicio',
            'equipo-asignado' => 'sistemas.inicio',
        ];
        abort_unless(isset($routes[$this->section]), 404);

        $record = $this->trabajador->{$this->sectionDefinitions()[$this->section]['relation']}()
            ->findOrFail($recordId);
        $this->authorize('update', $record);

        $parameters = match ($this->section) {
            'historial-laboral' => [
                'trabajador' => $this->trabajador->id,
                'editar' => $record->id,
                'desde_expediente' => 1,
            ],
            'incapacidades' => [
                'editar_incapacidad' => $record->id,
                'trabajador' => $this->trabajador->id,
                'desde_expediente' => 1,
            ],
            'vacaciones' => [
                'editar_vacacion' => $record->id,
                'trabajador' => $this->trabajador->id,
                'desde_expediente' => 1,
            ],
            'evaluaciones-clinicas' => [
                'editar_evaluacion' => $record->id,
                'trabajador' => $this->trabajador->id,
                'desde_expediente' => 1,
            ],
            'evaluaciones-psicologicas' => [
                'editar_evaluacion' => $record->id,
                'trabajador' => $this->trabajador->id,
                'desde_expediente' => 1,
            ],
            'equipo-asignado' => [
                'editar_asignacion' => $record->id,
                'trabajador' => $this->trabajador->id,
                'desde_expediente' => 1,
            ],
        };

        return redirect()->route($routes[$this->section], $parameters);
    }

    public function editSizeProfile()
    {
        abort_unless($this->section === 'epp-asignado', 404);
        $profile = $this->trabajador->datosEppTr;
        abort_unless($profile, 404);
        $this->authorize('update', $profile);

        return redirect()->route('seguridad.inicio', [
            'editar_tallas' => $this->trabajador->id,
            'desde_expediente' => 1,
        ]);
    }

    public function editRelatedRecord(int $recordId): void
    {
        abort_unless(in_array($this->section, [
            'contactos-emergencia',
            'dependientes-familiares',
        ], true), 404);

        $record = $this->trabajador->{$this->sectionDefinitions()[$this->section]['relation']}()
            ->findOrFail($recordId);
        $this->authorize('update', $record);

        $this->editingRelatedSection = $this->section;
        $this->editingRelatedRecordId = $record->id;
        $this->relatedForm = $record->only($this->section === 'contactos-emergencia'
            ? ['parentesco_id', 'emergencia_c', 'telefono_emergencia']
            : [
                'parentesco_id',
                'nombre',
                'apellido_paterno',
                'apellido_materno',
                'sexo',
                'curp',
                'es_beneficiario',
            ]);
        $this->resetValidation();
    }

    public function saveRelatedRecord(): void
    {
        abort_unless(
            $this->editingRelatedRecordId !== null
            && $this->section === $this->editingRelatedSection
            && in_array($this->section, ['contactos-emergencia', 'dependientes-familiares'], true),
            404,
        );

        $record = $this->trabajador->{$this->sectionDefinitions()[$this->section]['relation']}()
            ->findOrFail($this->editingRelatedRecordId);
        $this->authorize('update', $record);

        $rules = $this->section === 'contactos-emergencia'
            ? [
                'relatedForm.parentesco_id' => ['required', 'integer', 'exists:parentescos,id'],
                'relatedForm.emergencia_c' => ['required', 'string', 'max:50'],
                'relatedForm.telefono_emergencia' => ['required', 'string', 'max:50'],
            ]
            : [
                'relatedForm.parentesco_id' => ['required', 'integer', 'exists:parentescos,id'],
                'relatedForm.nombre' => ['required', 'string', 'max:100'],
                'relatedForm.apellido_paterno' => ['required', 'string', 'max:100'],
                'relatedForm.apellido_materno' => ['nullable', 'string', 'max:100'],
                'relatedForm.sexo' => ['required', Rule::in(['hombre', 'mujer'])],
                'relatedForm.curp' => ['required', 'string', 'size:18'],
                'relatedForm.es_beneficiario' => ['required', 'boolean'],
            ];
        $validated = $this->validate($rules)['relatedForm'];
        $fields = array_map(
            fn (string $field): string => substr($field, strlen('relatedForm.')),
            array_keys($rules),
        );
        $record->update(Arr::only($validated, $fields));

        $this->cancelRelatedEdit();
        session()->flash('status', 'El registro quedó actualizado.');
    }

    public function cancelRelatedEdit(): void
    {
        $this->editingRelatedSection = null;
        $this->editingRelatedRecordId = null;
        $this->relatedForm = [];
        $this->resetValidation();
    }

    public function editInformation(): void
    {
        $trabajador = Trabajador::query()
            ->with(['informacionPersonal', 'domicilio'])
            ->findOrFail($this->trabajador->id);

        $this->authorize('update', $trabajador);
        $this->authorize(
            $trabajador->informacionPersonal ? 'update' : 'create',
            $trabajador->informacionPersonal ?? InformacionPersonal::class,
        );
        $this->authorize(
            $trabajador->domicilio ? 'update' : 'create',
            $trabajador->domicilio ?? Domicilio::class,
        );

        $this->editForm = array_merge(
            $trabajador->only([
                'nt',
                'nombre',
                'apellido_paterno',
                'apellido_materno',
                'sexo',
                'nss',
                'curp',
                'rfc',
                'lugar_nacimiento',
                'tipo_sangre_id',
            ]),
            ['fecha_nacimiento' => $trabajador->fecha_nacimiento?->format('Y-m-d') ?? ''],
            $trabajador->informacionPersonal?->only([
                'estado_civil_id',
                'nombre_conyuge',
                'celular',
                'telefono',
                'correo',
                'licencia_conducir',
                'tipo_licencia',
            ]) ?? [],
            $trabajador->domicilio?->only([
                'direccion',
                'colonia',
                'municipio',
                'cp',
            ]) ?? [],
        );

        $this->editPhoto = null;
        $this->editingInformation = true;
        $this->resetValidation();
    }

    public function saveInformation(): void
    {
        $trabajador = Trabajador::query()
            ->with(['informacionPersonal', 'domicilio'])
            ->findOrFail($this->trabajador->id);

        $this->authorize('update', $trabajador);
        $this->authorize(
            $trabajador->informacionPersonal ? 'update' : 'create',
            $trabajador->informacionPersonal ?? InformacionPersonal::class,
        );
        $this->authorize(
            $trabajador->domicilio ? 'update' : 'create',
            $trabajador->domicilio ?? Domicilio::class,
        );

        $validated = $this->validate($this->editRules());
        $form = $validated['editForm'];
        $uploadedPhoto = $this->editPhoto;
        $oldPhotoPath = $trabajador->foto_path;
        $newPhotoPath = null;

        try {
            if ($uploadedPhoto) {
                $newPhotoPath = $uploadedPhoto->store('trabajadores/fotos', 'public');

                if (! is_string($newPhotoPath) || $newPhotoPath === '') {
                    throw new RuntimeException('No fue posible guardar la nueva fotografía.');
                }

                $form['foto_path'] = $newPhotoPath;
            }

            DB::transaction(function () use ($trabajador, $form): void {
                $trabajador->update(Arr::only($form, [
                    'nt',
                    'nombre',
                    'apellido_paterno',
                    'apellido_materno',
                    'sexo',
                    'nss',
                    'curp',
                    'rfc',
                    'fecha_nacimiento',
                    'lugar_nacimiento',
                    'tipo_sangre_id',
                    'foto_path',
                ]));

                $trabajador->informacionPersonal()->updateOrCreate(
                    [],
                    Arr::only($form, [
                        'estado_civil_id',
                        'nombre_conyuge',
                        'celular',
                        'telefono',
                        'correo',
                        'licencia_conducir',
                        'tipo_licencia',
                    ]),
                );

                $trabajador->domicilio()->updateOrCreate(
                    [],
                    Arr::only($form, [
                        'direccion',
                        'colonia',
                        'municipio',
                        'cp',
                    ]),
                );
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
            && str_starts_with($oldPhotoPath, 'trabajadores/fotos/')
        ) {
            Storage::disk('public')->delete($oldPhotoPath);
        }

        $this->trabajador->refresh();
        $this->editingInformation = false;
        $this->editPhoto = null;
        $this->resetValidation();

        session()->flash('status', 'La información del trabajador quedó actualizada.');
    }

    public function cancelInformationEdit(): void
    {
        $this->editingInformation = false;
        $this->editPhoto = null;
        $this->resetValidation();
    }

    public function render(): View
    {
        $this->authorize('view', $this->trabajador);
        $this->authorizeCurrentSection();

        $definition = $this->sectionDefinitions()[$this->section];
        $canEditRecords = in_array($this->section, [
            'historial-laboral',
            'incapacidades',
            'vacaciones',
            'evaluaciones-clinicas',
            'evaluaciones-psicologicas',
            'equipo-asignado',
        ], true);
        $sections = array_filter(
            $this->sectionDefinitions(),
            fn (array $section, string $key): bool => $this->canViewSection($key),
            ARRAY_FILTER_USE_BOTH,
        );
        $details = [];
        $records = null;
        $recordColumns = [];
        $actions = ['create' => false, 'update' => false];

        $this->loadAuthorizedRelations();
        $canViewEppSizeProfile = $this->section === 'epp-asignado'
            && auth()->user()->can('viewAny', DatosEppTr::class);
        $sizeProfile = $canViewEppSizeProfile
            ? $this->trabajador->datosEppTr
            : null;
        $currentHistory = $this->trabajador->historialLaboral()
            ->whereDate('fecha_inicio', '<=', today()->toDateString())
            ->with(['departamento', 'gerenciaTrabajador', 'gerencia', 'obra', 'puesto'])
            ->orderByDesc('fecha_inicio')
            ->orderByDesc('id')
            ->first()
            ?? $this->trabajador->historialLaboral()
                ->with(['departamento', 'gerenciaTrabajador', 'gerencia', 'obra', 'puesto'])
                ->orderByDesc('fecha_inicio')
                ->orderByDesc('id')
                ->first();
        $photoUrl = $this->publicPhotoUrl($this->trabajador->foto_path);
        $editPhotoUrl = $this->editingInformation
            ? $this->publicPhotoUrl($this->trabajador->foto_path)
            : null;
        $origin = self::ORIGIN_ROUTES[$this->origin] ?? null;
        $clinicalEvaluation = $this->selectedClinicalEvaluation();
        $clinicalEvaluationGroups = $clinicalEvaluation
            ? $this->clinicalEvaluationFieldGroups($clinicalEvaluation)
            : [];
        $psychologicalEvaluation = $this->selectedPsychologicalEvaluation();
        $psychologicalEvaluationGroups = $psychologicalEvaluation
            ? $this->psychologicalEvaluationFieldGroups($psychologicalEvaluation)
            : [];

        if ($this->section === 'datos-generales') {
            $details = [
                'Número de trabajador' => $this->trabajador->nt,
                'Nombre completo' => trim(implode(' ', array_filter([
                    $this->trabajador->nombre,
                    $this->trabajador->apellido_paterno,
                    $this->trabajador->apellido_materno,
                ]))),
                'Sexo' => $this->trabajador->sexo,
                'Fecha de nacimiento' => $this->trabajador->fecha_nacimiento,
                'CURP' => $this->trabajador->curp,
                'RFC' => $this->trabajador->rfc,
                'NSS' => $this->trabajador->nss,
                'Lugar de nacimiento' => $this->trabajador->lugar_nacimiento,
                'Tipo de sangre' => $this->trabajador->tipoSangre?->nombre,
            ];
        } elseif ($this->section === 'informacion-personal' || $this->section === 'domicilio') {
            $relation = $definition['relation'];
            if ($this->section === 'informacion-personal') {
                $this->trabajador->loadMissing('informacionPersonal.estadoCivil');
            } else {
                $this->trabajador->loadMissing('domicilio');
            }
            $record = $this->trabajador->{$relation};
            $details = $record
                ? collect($definition['columns'])
                    ->mapWithKeys(fn (string $field, string $label): array => [$label => data_get($record, $field)])
                    ->all()
                : [];
            $actions = [
                'create' => ! $record && auth()->user()->can('create', $definition['model']),
                'update' => (bool) $record && auth()->user()->can('update', $record),
            ];
        } else {
            $relation = $this->trabajador->{$definition['relation']}();
            if ($definition['with'] !== []) {
                $relation->with($definition['with']);
            }

            if ($this->section === 'incapacidades') {
                $relation->clasificable()
                    ->orderByDesc('fecha_inicio')
                    ->orderByDesc('id');
            } else {
                $relation->orderByDesc('id');
            }

            $records = $relation->paginate(10);
            $recordColumns = $definition['columns'];
        }

        return view('livewire.trabajadores.expediente', [
            'sections' => $sections,
            'currentSectionKey' => $this->section,
            'activeSection' => $definition,
            'details' => $details,
            'records' => $records,
            'recordColumns' => $recordColumns,
            'canEditRecords' => $canEditRecords,
            'clinicalEvaluation' => $clinicalEvaluation,
            'clinicalEvaluationGroups' => $clinicalEvaluationGroups,
            'psychologicalEvaluation' => $psychologicalEvaluation,
            'psychologicalEvaluationGroups' => $psychologicalEvaluationGroups,
            'incapacityStatistics' => $this->section === 'incapacidades'
                ? IncapacidadStatistics::ultimosDoceMeses($this->trabajador->id)
                : null,
            'canViewEppSizeProfile' => $canViewEppSizeProfile,
            'sizeProfile' => $sizeProfile,
            'actions' => $actions,
            'photoUrl' => $photoUrl,
            'editPhotoUrl' => $editPhotoUrl,
            'employmentSummary' => [
                'Puesto actual' => $currentHistory?->puesto?->nombre ?? '—',
                'Departamento actual' => $currentHistory?->departamento?->nombre ?? '—',
                'Gerencia organizacional' => $currentHistory?->gerenciaTrabajador?->nombre ?? '—',
                'Gerencia histórica (sistema anterior)' => $currentHistory?->gerencia?->nombre ?? '—',
                'Obra actual' => $currentHistory?->obra?->nombre ?? '—',
                'Estado laboral' => $currentHistory?->estado_vigencia ?? 'Sin historial',
            ],
            'backUrl' => $origin === null ? route('trabajadores.index') : route($origin['route']),
            'backLabel' => $origin['label'] ?? 'Regresar a trabajadores',
            'tiposSangre' => $this->editingInformation
                ? TipoSangre::query()->orderBy('nombre')->get()
                : collect(),
            'estadosCiviles' => $this->editingInformation
                ? EstadoCivil::query()->orderBy('nombre')->get()
                : collect(),
            'parentescos' => $this->editingRelatedRecordId !== null
                ? Parentesco::query()->orderBy('nombre')->get()
                : collect(),
        ])->layout('layouts.app', ['title' => 'Expediente | Capital Humano']);
    }

    private function editRules(): array
    {
        return [
            'editForm.nt' => ['required', 'string', 'max:15', Rule::unique('trabajadors', 'nt')->ignore($this->trabajador->id)],
            'editForm.nombre' => ['required', 'string', 'max:100'],
            'editForm.apellido_paterno' => ['required', 'string', 'max:100'],
            'editForm.apellido_materno' => ['nullable', 'string', 'max:100'],
            'editForm.sexo' => ['required', Rule::in(['hombre', 'mujer'])],
            'editForm.nss' => ['nullable', 'string', 'max:20'],
            'editForm.curp' => ['required', 'string', 'size:18', Rule::unique('trabajadors', 'curp')->ignore($this->trabajador->id)],
            'editForm.rfc' => ['nullable', 'string', 'max:13'],
            'editForm.fecha_nacimiento' => ['required', 'date'],
            'editForm.lugar_nacimiento' => ['required', 'string', 'max:150'],
            'editForm.tipo_sangre_id' => ['required', 'integer', 'exists:tipo_sangres,id'],
            'editForm.estado_civil_id' => ['required', 'integer', 'exists:estado_civils,id'],
            'editForm.nombre_conyuge' => ['nullable', 'string', 'max:100'],
            'editForm.celular' => ['nullable', 'string', 'max:20'],
            'editForm.telefono' => ['nullable', 'string', 'max:20'],
            'editForm.correo' => ['nullable', 'email', 'max:100'],
            'editForm.licencia_conducir' => ['required', 'boolean'],
            'editForm.tipo_licencia' => ['nullable', 'string', 'max:50'],
            'editForm.direccion' => ['required', 'string', 'max:200'],
            'editForm.colonia' => ['required', 'string', 'max:100'],
            'editForm.municipio' => ['required', 'string', 'max:100'],
            'editForm.cp' => ['required', 'string', 'max:5'],
            'editPhoto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    private function loadAuthorizedRelations(): void
    {
        $relations = ['tipoSangre'];

        foreach ($this->sectionDefinitions() as $key => $definition) {
            if ($key === 'datos-generales' || ! $this->canViewSection($key)) {
                continue;
            }

            $relations[] = $definition['relation'];

            foreach ($definition['with'] as $nestedRelation) {
                $relations[] = $definition['relation'].'.'.$nestedRelation;
            }

            if ($key === 'epp-asignado' && auth()->user()->can('viewAny', DatosEppTr::class)) {
                $relations[] = 'datosEppTr';
            }
        }

        $this->trabajador->loadMissing($relations);
    }

    private function publicPhotoUrl(?string $path): ?string
    {
        if (! filled($path) || ! Storage::disk('public')->exists($path)) {
            return null;
        }

        return asset('storage/'.$path);
    }

    private function authorizeCurrentSection(): void
    {
        abort_unless(isset($this->sectionDefinitions()[$this->section]), 404);
        $this->authorizeSection($this->section);
    }

    private function authorizeSection(string $section): void
    {
        $definition = $this->sectionDefinitions()[$section];

        if ($section === 'datos-generales') {
            $this->authorize('view', $this->trabajador);

            return;
        }

        Gate::authorize('viewAny', $definition['model']);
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
                'ID del trabajador' => $evaluation->trabajador_id,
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
                    'Gerencia histórica (sistema anterior)' => 'gerencia.nombre',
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
                ],
                'with' => [],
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
                    'Tema' => 'tema',
                    'Tipo' => 'tipo',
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
}
