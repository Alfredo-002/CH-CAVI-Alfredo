<?php

namespace App\Livewire\Trabajadores;

use App\Http\Requests\StoreContactoEmergenciaRequest;
use App\Http\Requests\StoreDependienteFamiliarRequest;
use App\Http\Requests\StoreDomicilioRequest;
use App\Http\Requests\StoreEscolaridadRequest;
use App\Http\Requests\StoreHistorialTrabajadorRequest;
use App\Http\Requests\StoreInformacionPersonalRequest;
use App\Http\Requests\StoreTrabajadorRequest;
use App\Models\ContactoEmergencia;
use App\Models\Departamento;
use App\Models\DependienteFamiliar;
use App\Models\Domicilio;
use App\Models\Empresa;
use App\Models\EstadoCivil;
use App\Models\Escolaridad;
use App\Models\GerenciaTrabajador;
use App\Models\HistorialTrabajador;
use App\Models\InformacionPersonal;
use App\Models\Obra;
use App\Models\Parentesco;
use App\Models\Puesto;
use App\Models\TipoSangre;
use App\Models\Trabajador;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use RuntimeException;
use Throwable;

class Index extends Component
{
    use WithFileUploads;
    use WithPagination;

    public string $search = '';

    public ?int $editingId = null;

    public bool $wizardOpen = false;

    #[Locked]
    public int $step = 1;

    public array $form = [
        'nt' => '',
        'nombre' => '',
        'apellido_paterno' => '',
        'apellido_materno' => '',
        'sexo' => '',
        'nss' => '',
        'curp' => '',
        'rfc' => '',
        'fecha_nacimiento' => '',

        /*
         * Lugar de nacimiento ahora se captura como texto libre.
         *
         * Ejemplos:
         * Sombrerete, Zac.
         * Fresnillo, Zac.
         * Durango, Dgo.
         */
        'lugar_nacimiento' => '',

        'tipo_sangre_id' => '',
        'empresa_id' => '',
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

    public array $contacto = [
        'parentesco_id' => '',
        'emergencia_c' => '',
        'telefono_emergencia' => '',
    ];

    public array $escolaridad = [
        'escolaridad' => '',
        'profesion' => '',
        'doc_profecion' => '',
        'matricula_cp' => '',
        'estudia' => '',
        'estudia_algo' => '',
        'becas_escolares' => '',
        'grado_escolar' => '',
    ];

    public array $historial = [
        'departamento_id' => '',
        'obra_id' => '',
        'puesto_id' => '',
        'gerencia_trabajador_id' => '',
        'fecha_inicio' => '',
        'fecha_fin' => '',
        'salario_base' => '',
        'salario_diario' => '',
        'registro_patronal' => '',
        'activo' => true,
        'correo_laboral' => '',
    ];

    public array $dependientes = [];

    public $foto = null;

    public function mount(): void
    {
        $this->authorize('viewAny', Trabajador::class);

        if (request()->query('crear') === '1') {
            $this->startNewWorker();
        }
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatedForm(mixed $value, ?string $key = null): void
    {
        if (! $this->wizardOpen || $this->editingId !== null) {
            return;
        }

        if ($key === 'estado_civil_id' && ! $this->spouseDetailsEnabled()) {
            $this->form['nombre_conyuge'] = '';
            $this->form['telefono'] = '';
            $this->resetValidation(['form.nombre_conyuge', 'form.telefono']);
        }

        if ($key === 'licencia_conducir' && ! $this->hasDrivingLicense()) {
            $this->form['tipo_licencia'] = '';
            $this->resetValidation('form.tipo_licencia');
        }
    }

    public function updatedEscolaridad(mixed $value, ?string $key = null): void
    {
        if (
            ! $this->wizardOpen
            || $this->editingId !== null
            || $key !== 'estudia'
            || $this->currentlyStudying()
        ) {
            return;
        }

        $this->escolaridad['estudia_algo'] = '';
        $this->escolaridad['becas_escolares'] = '';
        $this->resetValidation([
            'escolaridad.estudia_algo',
            'escolaridad.becas_escolares',
        ]);
    }

    public function startNewWorker(): void
    {
        $this->authorize('create', Trabajador::class);

        $this->resetRegistration();
        $this->wizardOpen = true;
    }

    public function nextStep(): void
    {
        $this->authorize('create', Trabajador::class);

        if (! $this->wizardOpen || $this->step >= 8) {
            abort(
                409,
                'El paso de registro solicitado no está disponible.'
            );
        }

        $this->normalizeConditionalWizardFields();

        $this->validate(
            $this->rulesForStep($this->step)
        );

        $this->step++;

        $this->resetValidation();
    }

    public function previousStep(): void
    {
        $this->authorize('create', Trabajador::class);

        if (! $this->wizardOpen || $this->step <= 1) {
            abort(
                409,
                'El paso de registro solicitado no está disponible.'
            );
        }

        $this->step--;

        $this->resetValidation();
    }

    public function addDependent(): void
    {
        $this->authorize(
            'create',
            DependienteFamiliar::class
        );

        abort_unless(
            $this->wizardOpen && $this->step === 6,
            409
        );

        $this->dependientes[] = [
            'parentesco_id' => '',
            'nombre' => '',
            'apellido_paterno' => '',
            'apellido_materno' => '',
            'sexo' => '',
            'curp' => '',
            'es_beneficiario' => false,
        ];
    }

    public function removeDependent(int $index): void
    {
        $this->authorize(
            'create',
            DependienteFamiliar::class
        );

        abort_unless(
            $this->wizardOpen && $this->step === 6,
            409
        );

        abort_unless(
            array_key_exists($index, $this->dependientes),
            404
        );

        unset($this->dependientes[$index]);

        $this->dependientes = array_values(
            $this->dependientes
        );
    }

    public function registerWorker()
    {
        $this->authorize('create', Trabajador::class);

        if (! $this->wizardOpen || $this->step !== 8) {
            abort(
                409,
                'Completa los pasos y revisa la información antes de registrar.'
            );
        }

        $this->authorizeRegistrationRelations();
        $this->normalizeConditionalWizardFields();
        $this->historial['activo'] = true;

        $validated = $this->validate(
            $this->registrationRules()
        );

        $disk = Storage::disk('public');

        $photoPath = $disk->putFile(
            'trabajadores/fotos',
            $validated['foto']
        );

        if (! is_string($photoPath) || $photoPath === '') {
            throw ValidationException::withMessages([
                'foto' => 'No fue posible guardar la fotografía. Intenta nuevamente.',
            ]);
        }

        try {
            $trabajador = DB::transaction(
                function () use (
                    $validated,
                    $photoPath
                ): Trabajador {
                    $trabajadorData = Arr::only(
                        $validated['form'],
                        [
                            'nt',
                            'nombre',
                            'apellido_paterno',
                            'apellido_materno',
                            'sexo',
                            'nss',
                            'curp',
                            'rfc',
                            'fecha_nacimiento',

                            // Nuevo campo de texto libre.
                            'lugar_nacimiento',

                            'tipo_sangre_id',
                            'empresa_id',
                        ]
                    );

                    $trabajadorData['foto_path'] = $photoPath;

                    $trabajador = Trabajador::query()->create(
                        $this->nullableValues($trabajadorData)
                    );

                    $trabajador
                        ->informacionPersonal()
                        ->create(
                            $this->nullableValues(
                                Arr::only(
                                    $validated['form'],
                                    [
                                        'estado_civil_id',
                                        'nombre_conyuge',
                                        'celular',
                                        'telefono',
                                        'correo',
                                        'licencia_conducir',
                                        'tipo_licencia',
                                    ]
                                )
                            )
                        );

                    $trabajador
                        ->domicilio()
                        ->create(
                            Arr::only(
                                $validated['form'],
                                [
                                    'direccion',
                                    'colonia',
                                    'municipio',
                                    'cp',
                                ]
                            )
                        );

                    $trabajador
                        ->contactosEmergencia()
                        ->create(
                            $this->nullableValues(
                                $validated['contacto']
                            )
                        );

                    $trabajador
                        ->escolaridades()
                        ->create(
                            $this->nullableValues(
                                $validated['escolaridad']
                            )
                        );

                    foreach (
                        $validated['dependientes']
                        as $dependiente
                    ) {
                        $trabajador
                            ->dependientesFamiliares()
                            ->create(
                                $this->nullableValues(
                                    $dependiente
                                )
                            );
                    }

                    $trabajador
                        ->historialLaboral()
                        ->create(
                            $this->nullableValues(
                                $validated['historial']
                            )
                        );

                    return $trabajador;
                }
            );
        } catch (Throwable $exception) {
            if (
                $disk->exists($photoPath)
                && ! $disk->delete($photoPath)
            ) {
                throw new RuntimeException(
                    'La transacción de registro falló y no se pudo eliminar la fotografía temporal.',
                    previous: $exception,
                );
            }

            throw $exception;
        }

        session()->flash(
            'status',
            'Trabajador registrado correctamente.'
        );

        return redirect()->route(
            'trabajadores.expediente',
            $trabajador
        );
    }

    public function edit(int $trabajadorId): void
    {
        $trabajador = Trabajador::query()
            ->with([
                'informacionPersonal',
                'domicilio',
            ])
            ->findOrFail($trabajadorId);

        $this->authorize('update', $trabajador);

        $this->resetRegistration();

        $this->editingId = $trabajador->id;

        $this->form = array_merge(
            $this->form,
            $trabajador->only([
                'nt',
                'nombre',
                'apellido_paterno',
                'apellido_materno',
                'sexo',
                'nss',
                'curp',
                'rfc',

                // Nuevo campo de texto.
                'lugar_nacimiento',

                'tipo_sangre_id',
            ]),
            [
                'fecha_nacimiento' => $trabajador
                    ->fecha_nacimiento
                    ?->format('Y-m-d') ?? '',
            ],
            $trabajador
                ->informacionPersonal
                ?->only([
                    'estado_civil_id',
                    'nombre_conyuge',
                    'celular',
                    'telefono',
                    'correo',
                    'licencia_conducir',
                    'tipo_licencia',
                ]) ?? [],
            $trabajador
                ->domicilio
                ?->only([
                    'direccion',
                    'colonia',
                    'municipio',
                    'cp',
                ]) ?? []
        );

        $this->resetValidation();
    }

    public function saveEdit(): void
    {
        $trabajador = Trabajador::query()
            ->with([
                'informacionPersonal',
                'domicilio',
            ])
            ->findOrFail($this->editingId);

        $this->authorize('update', $trabajador);

        $this->authorize(
            $trabajador->informacionPersonal
                ? 'update'
                : 'create',
            $trabajador->informacionPersonal
                ?? InformacionPersonal::class,
        );

        $this->authorize(
            $trabajador->domicilio
                ? 'update'
                : 'create',
            $trabajador->domicilio
                ?? Domicilio::class,
        );

        $form = $this
            ->validate($this->editRules())['form'];

        DB::transaction(
            function () use (
                $trabajador,
                $form
            ): void {
                $trabajador->update(
                    $this->nullableValues(
                        Arr::only(
                            $form,
                            [
                                'nt',
                                'nombre',
                                'apellido_paterno',
                                'apellido_materno',
                                'sexo',
                                'nss',
                                'curp',
                                'rfc',
                                'fecha_nacimiento',

                                // Nuevo campo de texto.
                                'lugar_nacimiento',

                                'tipo_sangre_id',
                            ]
                        )
                    )
                );

                $trabajador
                    ->informacionPersonal()
                    ->updateOrCreate(
                        [],
                        $this->nullableValues(
                            Arr::only(
                                $form,
                                [
                                    'estado_civil_id',
                                    'nombre_conyuge',
                                    'celular',
                                    'telefono',
                                    'correo',
                                    'licencia_conducir',
                                    'tipo_licencia',
                                ]
                            )
                        )
                    );

                $trabajador
                    ->domicilio()
                    ->updateOrCreate(
                        [],
                        Arr::only(
                            $form,
                            [
                                'direccion',
                                'colonia',
                                'municipio',
                                'cp',
                            ]
                        )
                    );
            }
        );

        session()->flash(
            'status',
            'Cambios guardados correctamente.'
        );

        $this->cancelEdit();
    }

    public function delete(int $trabajadorId): void
    {
        $trabajador = Trabajador::query()
            ->findOrFail($trabajadorId);

        $this->authorize('delete', $trabajador);

        $trabajador->delete();

        session()->flash(
            'status',
            'Trabajador dado de baja.'
        );
    }

    public function cancelEdit(): void
    {
        $this->editingId = null;
        $this->form = $this->emptyForm();

        $this->resetValidation();
    }

    public function cancelWizard(): void
    {
        $this->resetRegistration();
        $this->resetValidation();
    }

    public function render(): View
    {
        $this->authorize('viewAny', Trabajador::class);

        $trabajadores = Trabajador::query()
            ->with([
                'tipoSangre',
            ])
            ->when(
                $this->search !== '',
                function (Builder $query): void {
                    $search = trim($this->search);

                    $query->where(
                        function (Builder $query) use ($search): void {
                            $query
                                ->where(
                                    'nt',
                                    'like',
                                    '%'.$search.'%'
                                )
                                ->orWhere(
                                    'nombre',
                                    'like',
                                    '%'.$search.'%'
                                )
                                ->orWhere(
                                    'apellido_paterno',
                                    'like',
                                    '%'.$search.'%'
                                )
                                ->orWhere(
                                    'apellido_materno',
                                    'like',
                                    '%'.$search.'%'
                                )
                                ->orWhere(
                                    'curp',
                                    'like',
                                    '%'.$search.'%'
                                )
                                ->orWhere(
                                    'nss',
                                    'like',
                                    '%'.$search.'%'
                                )
                                ->orWhere(
                                    'lugar_nacimiento',
                                    'like',
                                    '%'.$search.'%'
                                );
                        }
                    );
                }
            )
            ->orderBy('apellido_paterno')
            ->orderBy('apellido_materno')
            ->orderBy('nombre')
            ->paginate(15);

        return view(
            'livewire.trabajadores.index',
            [
                'trabajadores' => $trabajadores,

                'estadosCiviles' => EstadoCivil::query()
                    ->orderBy('nombre')
                    ->get(),

                /*
                 * Ya no se consulta LugarNacimiento.
                 * El lugar se escribe directamente en el formulario.
                 */

                'tiposSangre' => TipoSangre::query()
                    ->orderBy('nombre')
                    ->get(),

                'empresas' => Empresa::query()
                    ->orderBy('razon_social')
                    ->get(),

                'spouseFieldsEnabled' => $this->spouseDetailsEnabled(),
                'licenseTypeEnabled' => $this->hasDrivingLicense(),
                'currentStudyDetailsEnabled' => $this->currentlyStudying(),

                'parentescos' => Parentesco::query()
                    ->orderBy('nombre')
                    ->get(),

                'gerenciaTrabajadores' => GerenciaTrabajador::query()
                    ->orderBy('nombre')
                    ->get(),

                'departamentos' => Departamento::query()
                    ->where('activo', true)
                    ->orderBy('nombre')
                    ->get(),

                'obras' => Obra::query()
                    ->where('activo', true)
                    ->orderBy('nombre')
                    ->get(),

                'puestos' => Puesto::query()
                    ->where('activo', true)
                    ->orderBy('nombre')
                    ->get(),
            ]
        )->layout('layouts.app');
    }

    private function authorizeRegistrationRelations(): void
    {
        Gate::authorize(
            'create',
            InformacionPersonal::class
        );

        Gate::authorize(
            'create',
            Domicilio::class
        );

        Gate::authorize(
            'create',
            ContactoEmergencia::class
        );

        Gate::authorize(
            'create',
            Escolaridad::class
        );

        Gate::authorize(
            'create',
            HistorialTrabajador::class
        );

        if ($this->dependientes !== []) {
            Gate::authorize(
                'create',
                DependienteFamiliar::class
            );
        }
    }

    private function registrationRules(): array
    {
        $rules = array_merge(
            $this->prefixedRules(
                (new StoreTrabajadorRequest())->rules(),
                'form'
            ),

            $this->prefixedRules(
                (new StoreInformacionPersonalRequest())->rules(),
                'form',
                ['trabajador_id']
            ),

            $this->prefixedRules(
                (new StoreDomicilioRequest())->rules(),
                'form',
                ['trabajador_id']
            ),

            $this->prefixedRules(
                (new StoreContactoEmergenciaRequest())->rules(),
                'contacto',
                ['trabajador_id']
            ),

            $this->prefixedRules(
                (new StoreEscolaridadRequest())->rules(),
                'escolaridad',
                ['trabajador_id']
            ),

            [
                'dependientes' => [
                    'array',
                ],
            ],

            $this->dependentRules(),

            $this->prefixedRules(
                (new StoreHistorialTrabajadorRequest())->rules(),
                'historial',
                ['trabajador_id']
            ),

            [
                'foto' => [
                    'required',
                    'image',
                    'mimes:jpg,jpeg,png,webp',
                    'max:5120',
                ],
            ],
        );

        return array_replace($rules, $this->identificationRules());
    }

    private function rulesForStep(int $step): array
    {
        return match ($step) {
            1 => $this->identificationRules(),

            2 => $this->prefixedRules(
                (new StoreInformacionPersonalRequest())->rules(),
                'form',
                ['trabajador_id']
            ),

            3 => $this->prefixedRules(
                (new StoreDomicilioRequest())->rules(),
                'form',
                ['trabajador_id']
            ),

            4 => $this->prefixedRules(
                (new StoreContactoEmergenciaRequest())->rules(),
                'contacto',
                ['trabajador_id']
            ),

            5 => $this->prefixedRules(
                (new StoreEscolaridadRequest())->rules(),
                'escolaridad',
                ['trabajador_id']
            ),

            6 => array_merge(
                [
                    'dependientes' => [
                        'array',
                    ],
                ],
                $this->dependentRules()
            ),

            7 => $this->prefixedRules(
                (new StoreHistorialTrabajadorRequest())->rules(),
                'historial',
                ['trabajador_id']
            ),

            8 => [
                'foto' => [
                    'required',
                    'image',
                    'mimes:jpg,jpeg,png,webp',
                    'max:5120',
                ],
            ],

            default => [],
        };
    }

    private function identificationRules(): array
    {
        $rules = $this->prefixedRules(
            (new StoreTrabajadorRequest())->rules(),
            'form'
        );

        foreach ([
            'nt',
            'nombre',
            'apellido_paterno',
            'apellido_materno',
            'sexo',
            'fecha_nacimiento',
            'curp',
            'nss',
            'rfc',
            'lugar_nacimiento',
            'tipo_sangre_id',
        ] as $field) {
            $key = 'form.'.$field;
            $fieldRules = array_values(array_filter(
                $rules[$key],
                fn (mixed $rule): bool => $rule !== 'nullable' && $rule !== 'sometimes',
            ));

            if (! in_array('required', $fieldRules, true)) {
                array_unshift($fieldRules, 'required');
            }

            $rules[$key] = $fieldRules;
        }

        return $rules;
    }

    private function normalizeConditionalWizardFields(): void
    {
        if (! $this->spouseDetailsEnabled()) {
            $this->form['nombre_conyuge'] = '';
            $this->form['telefono'] = '';
        }

        if (! $this->hasDrivingLicense()) {
            $this->form['tipo_licencia'] = '';
        }

        if (! $this->currentlyStudying()) {
            $this->escolaridad['estudia_algo'] = '';
            $this->escolaridad['becas_escolares'] = '';
        }
    }

    private function spouseDetailsEnabled(): bool
    {
        $estadoCivilId = $this->form['estado_civil_id'] ?? null;

        if (! is_scalar($estadoCivilId) || ! filled($estadoCivilId)) {
            return false;
        }

        $estadoCivil = EstadoCivil::query()
            ->whereKey($estadoCivilId)
            ->value('nombre');
        $estadoCivil = mb_strtolower(trim((string) $estadoCivil));

        return in_array($estadoCivil, [
            'casado',
            'casado(a)',
            'casada',
            'unión libre',
            'union libre',
        ], true);
    }

    private function hasDrivingLicense(): bool
    {
        return filter_var(
            $this->form['licencia_conducir'] ?? false,
            FILTER_VALIDATE_BOOLEAN,
        );
    }

    private function currentlyStudying(): bool
    {
        return mb_strtolower(trim((string) ($this->escolaridad['estudia'] ?? ''))) === 'si';
    }

    private function editRules(): array
    {
        $rules = array_merge(
            $this->prefixedRules(
                (new StoreTrabajadorRequest())->rules(),
                'form'
            ),

            $this->prefixedRules(
                (new StoreInformacionPersonalRequest())->rules(),
                'form',
                ['trabajador_id']
            ),

            $this->prefixedRules(
                (new StoreDomicilioRequest())->rules(),
                'form',
                ['trabajador_id']
            ),
        );

        $rules['form.nt'] = [
            'required',
            'string',
            'max:15',
            Rule::unique('trabajadors', 'nt')
                ->ignore($this->editingId),
        ];

        $rules['form.curp'] = [
            'required',
            'string',
            'size:18',
            Rule::unique('trabajadors', 'curp')
                ->ignore($this->editingId),
        ];

        unset($rules['form.empresa_id']);

        return $rules;
    }

    private function dependentRules(): array
    {
        $rules = (
            new StoreDependienteFamiliarRequest()
        )->rules();

        unset($rules['trabajador_id']);

        $nestedRules = [];

        foreach ($rules as $field => $fieldRules) {
            $nestedRules[
                'dependientes.*.'.$field
            ] = $fieldRules;
        }

        return $nestedRules;
    }

    private function prefixedRules(
        array $rules,
        string $prefix,
        array $except = []
    ): array {
        $prefixed = [];

        foreach ($rules as $field => $fieldRules) {
            if (in_array($field, $except, true)) {
                continue;
            }

            $prefixed[
                $prefix.'.'.$field
            ] = $fieldRules;
        }

        return $prefixed;
    }

    private function nullableValues(array $values): array
    {
        foreach ($values as $key => $value) {
            if ($value === '') {
                $values[$key] = null;
            }
        }

        return $values;
    }

    private function emptyForm(): array
    {
        return [
            'nt' => '',
            'nombre' => '',
            'apellido_paterno' => '',
            'apellido_materno' => '',
            'sexo' => '',
            'nss' => '',
            'curp' => '',
            'rfc' => '',
            'fecha_nacimiento' => '',

            // Texto libre.
            'lugar_nacimiento' => '',

            'tipo_sangre_id' => '',
            'empresa_id' => '',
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
    }

    private function resetRegistration(): void
    {
        $this->wizardOpen = false;
        $this->step = 1;
        $this->editingId = null;
        $this->form = $this->emptyForm();

        $this->contacto = [
            'parentesco_id' => '',
            'emergencia_c' => '',
            'telefono_emergencia' => '',
        ];

        $this->escolaridad = [
            'escolaridad' => '',
            'profesion' => '',
            'doc_profecion' => '',
            'matricula_cp' => '',
            'estudia' => '',
            'estudia_algo' => '',
            'becas_escolares' => '',
            'grado_escolar' => '',
        ];

        $this->historial = [
            'departamento_id' => '',
            'obra_id' => '',
            'puesto_id' => '',
            'gerencia_trabajador_id' => '',
            'fecha_inicio' => '',
            'fecha_fin' => '',
            'salario_base' => '',
            'salario_diario' => '',
            'registro_patronal' => '',
            'activo' => true,
            'correo_laboral' => '',
        ];

        $this->dependientes = [];
        $this->foto = null;
    }
}