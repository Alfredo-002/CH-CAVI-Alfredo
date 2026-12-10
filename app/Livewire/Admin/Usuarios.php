<?php

namespace App\Livewire\Admin;

use App\Models\Gerencia;
use App\Models\TipoUsuarioCh;
use App\Models\Trabajador;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithPagination;

class Usuarios extends Component
{
    use WithPagination;

    public string $section = 'inicio';
    public string $search = '';
    public int $perPage = 10;
    public string $gerenciaFilter = '';
    public string $tipoFilter = '';
    public string $trabajadorFilter = '';
    public bool $showForm = false;
    public ?int $editingId = null;
    public string $workerSearch = '';
    public int $workerPerPage = 10;
    public array $workerAutofill = [];

    public array $form = [
        'name' => '',
        'usuario' => '',
        'email' => '',
        'trabajador_id' => '',
        'gerencia_id' => '',
        'tipo_usuario_id' => '',
        'password' => '',
        'password_confirmation' => '',
    ];

    public function mount(): void
    {
        abort_unless(auth()->user()?->isCentralAdmin(), 403);

        if (request()->routeIs('admin.usuarios')) {
            $this->section = 'usuarios';
        }
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingGerenciaFilter(): void
    {
        $this->resetPage();
    }

    public function updatingTipoFilter(): void
    {
        $this->resetPage();
    }

    public function updatingTrabajadorFilter(): void
    {
        $this->resetPage();
    }

    public function updatingPerPage(): void
    {
        $this->resetPage();
    }

    public function updatingWorkerSearch(): void
    {
        $this->resetPage('workersPage');
    }

    public function updatingWorkerPerPage(): void
    {
        $this->resetPage('workersPage');
    }

    public function openSection(string $section): void
    {
        abort_unless(
            in_array(
                $section,
                ['inicio', 'usuarios', 'expedientes', 'reportes'],
                true
            ),
            404
        );

        $this->section = $section;
        $this->resetValidation();
        $this->resetPage();
        $this->resetPage('workersPage');

        if ($section !== 'usuarios') {
            $this->showForm = false;
            $this->editingId = null;
        }

        if ($section !== 'expedientes') {
            $this->workerSearch = '';
        }
    }

    public function create(): void
    {
        $this->authorizeAdmin();

        $this->section = 'usuarios';
        $this->resetPage();
        $this->editingId = null;
        $this->showForm = true;
        $this->workerAutofill = [];

        $this->form = [
            'name' => '',
            'usuario' => '',
            'email' => '',
            'trabajador_id' => '',
            'gerencia_id' => '',
            'tipo_usuario_id' => '',
            'password' => '',
            'password_confirmation' => '',
        ];

        $this->resetValidation();
    }

    public function edit(int $userId): void
    {
        $this->authorizeAdmin();

        $user = User::query()->findOrFail($userId);

        $this->editingId = $user->id;
        $this->showForm = true;
        $this->workerAutofill = [];

        $this->form = [
            'name' => $user->name,
            'usuario' => $user->usuario,
            'email' => $user->email,
            'trabajador_id' => $user->trabajador_id
                ? (string) $user->trabajador_id
                : '',
            'gerencia_id' => $user->gerencia_id
                ? (string) $user->gerencia_id
                : '',
            'tipo_usuario_id' => $user->tipo_usuario_id
                ? (string) $user->tipo_usuario_id
                : '',
            'password' => '',
            'password_confirmation' => '',
        ];

        $this->resetValidation();
    }

    public function cancelForm(): void
    {
        $this->showForm = false;
        $this->editingId = null;
        $this->workerAutofill = [];
        $this->resetValidation();
    }

    public function updatedForm(mixed $value, ?string $key = null): void
    {
        if ($key !== 'trabajador_id' || $this->editingId !== null) {
            return;
        }

        $this->resetValidation('form.trabajador_id');
        $this->resetValidation('form.name');
        $this->resetValidation('form.email');
        $this->resetValidation('form.usuario');

        if (! filled($value)) {
            $this->clearWorkerAutofill();

            return;
        }

        if (! is_scalar($value)) {
            $this->clearWorkerAutofill();
            $this->addError(
                'form.trabajador_id',
                'El trabajador seleccionado no existe o ya está asociado a una cuenta.'
            );

            return;
        }

        $worker = Trabajador::query()
            ->with('informacionPersonal')
            ->whereDoesntHave('usuarioCuenta')
            ->find($value);

        if ($worker === null) {
            $this->clearWorkerAutofill();
            $this->addError(
                'form.trabajador_id',
                'El trabajador seleccionado no existe o ya está asociado a una cuenta.'
            );

            return;
        }

        $this->form['name'] = trim(implode(' ', array_filter([
            $worker->nombre,
            $worker->apellido_paterno,
            $worker->apellido_materno,
        ])));
        $this->form['email'] = $worker->informacionPersonal?->correo ?? '';
        $this->form['usuario'] = $this->suggestWorkerUsername($worker);
        $this->workerAutofill = [
            'name' => $this->form['name'],
            'email' => $this->form['email'],
            'usuario' => $this->form['usuario'],
        ];
    }

    public function save(): void
    {
        $this->authorizeAdmin();

        $validated = $this->validate($this->rules());
        $form = $validated['form'] ?? $validated;

        if ($this->editingId !== null) {
            $user = User::query()->findOrFail($this->editingId);

            if ($user->id === auth()->id() && $user->isCentralAdmin()) {
                $this->validateCentralAdminIdentity($form);
            }

            $this->updateUser($user, $form);

            session()->flash(
                'status',
                'Cuenta de usuario actualizada correctamente.'
            );
        } else {
            $created = DB::transaction(function () use ($form): User {
                return User::query()->create([
                    'name' => $form['name'],
                    'usuario' => $form['usuario'],
                    'email' => mb_strtolower(trim($form['email'])),
                    'trabajador_id' => $form['trabajador_id'] ?: null,
                    'gerencia_id' => $form['gerencia_id'],
                    'tipo_usuario_id' => $form['tipo_usuario_id'],
                    'password' => $form['password'],
                ]);
            });

            session()->flash(
                'status',
                "Cuenta {$created->usuario} creada correctamente."
            );
        }

        $this->cancelForm();
        $this->section = 'usuarios';
    }

    protected function rules(): array
    {
        $editingUser = $this->editingId !== null
            ? User::query()->with(['gerencia', 'tipoUsuario'])->find($this->editingId)
            : null;
        $editingCentralAdmin = $editingUser?->isCentralAdmin() ?? false;
        $passwordRules = ['nullable', 'string', 'min:12'];

        if ($this->editingId === null) {
            $passwordRules = [
                'required',
                'string',
                'min:12',
                'confirmed',
            ];
        } elseif (! empty($this->form['password'])) {
            $passwordRules[] = 'confirmed';
        }

        return [
            'form.name' => [
                'required',
                'string',
                'max:255',
            ],

            'form.usuario' => [
                'required',
                'string',
                'max:20',
                Rule::unique('users', 'usuario')->ignore($this->editingId),
            ],

            'form.email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($this->editingId),
                function (string $attribute, mixed $value, \Closure $fail) use ($editingCentralAdmin): void {
                    if (
                        ! $editingCentralAdmin
                        && mb_strtolower(trim((string) $value)) === User::EMAIL_ADMIN_CENTRAL
                    ) {
                        $fail('Este correo está reservado para la cuenta administrativa central.');
                    }
                },
            ],

            'form.trabajador_id' => [
                'nullable',
                'integer',
                Rule::exists('trabajadors', 'id'),
                Rule::unique('users', 'trabajador_id')
                    ->ignore($this->editingId),
                ...($this->editingId === null ? [
                    function (string $attribute, mixed $value, \Closure $fail): void {
                        if (filled($value) && ! Trabajador::query()->whereKey($value)->exists()) {
                            $fail('El trabajador seleccionado no existe o no está disponible.');
                        }
                    },
                ] : []),
            ],

            'form.gerencia_id' => [
                'required',
                'integer',
                function (string $attribute, mixed $value, \Closure $fail) use ($editingCentralAdmin): void {
                    $gerencia = Gerencia::query()->find($value);

                    if ($gerencia === null) {
                        $fail('La gerencia seleccionada no es válida.');
                    } elseif (! $editingCentralAdmin && $gerencia->nombre === 'Admin') {
                        $fail('La gerencia Admin está reservada para la cuenta administrativa central.');
                    }
                },
            ],

            'form.tipo_usuario_id' => [
                'required',
                'integer',
                function (string $attribute, mixed $value, \Closure $fail) use ($editingUser): void {
                    $tipo = TipoUsuarioCh::query()->find($value);

                    if ($tipo === null) {
                        $fail('El tipo de usuario seleccionado no es válido.');

                        return;
                    }

                    $tiposDisponibles = [
                        User::TIPO_ADMINISTRADOR,
                        User::TIPO_CONSULTA,
                    ];
                    $conservaTipoLegacy = $editingUser !== null
                        && (int) $editingUser->tipo_usuario_id === (int) $value;

                    if (! in_array($tipo->nombre, $tiposDisponibles, true) && ! $conservaTipoLegacy) {
                        $fail('Solo se pueden asignar los tipos Administrador y Consulta.');
                    }
                },
            ],

            'form.password' => $passwordRules,

            'form.password_confirmation' => [
                'nullable',
                'string',
            ],
        ];
    }

    public function render()
    {
        $this->authorizeAdmin();

        /*
        |--------------------------------------------------------------------------
        | Usuarios
        |--------------------------------------------------------------------------
        */

        $users = User::query()
            ->with([
                'trabajador',
                'gerencia',
                'tipoUsuario',
            ])
            ->when($this->search !== '', function (Builder $query): void {
                $term = '%' . trim($this->search) . '%';

                $query->where(
                    function (Builder $searchQuery) use ($term): void {
                        $searchQuery
                            ->where('name', 'like', $term)
                            ->orWhere('usuario', 'like', $term)
                            ->orWhere('email', 'like', $term)
                            ->orWhereHas(
                                'gerencia',
                                fn (Builder $relation) => $relation
                                    ->where('nombre', 'like', $term)
                            )
                            ->orWhereHas(
                                'tipoUsuario',
                                fn (Builder $relation) => $relation
                                    ->where('nombre', 'like', $term)
                            )
                            ->orWhereHas(
                                'trabajador',
                                function (Builder $relation) use ($term): void {
                                    $relation
                                        ->where('nt', 'like', $term)
                                        ->orWhere('nombre', 'like', $term)
                                        ->orWhere(
                                            'apellido_paterno',
                                            'like',
                                            $term
                                        )
                                        ->orWhere(
                                            'apellido_materno',
                                            'like',
                                            $term
                                        );
                                }
                            );
                    }
                );
            })
            ->when(
                $this->gerenciaFilter !== '',
                fn (Builder $query) => $query->where(
                    'gerencia_id',
                    $this->gerenciaFilter
                )
            )
            ->when(
                $this->tipoFilter !== '',
                fn (Builder $query) => $query->where(
                    'tipo_usuario_id',
                    $this->tipoFilter
                )
            )
            ->when(
                $this->trabajadorFilter === 'with',
                fn (Builder $query) => $query->whereNotNull('trabajador_id')
            )
            ->when(
                $this->trabajadorFilter === 'without',
                fn (Builder $query) => $query->whereNull('trabajador_id')
            )
            ->orderByDesc('created_at')
            ->paginate($this->perPage);

        /*
        |--------------------------------------------------------------------------
        | Expedientes
        |--------------------------------------------------------------------------
        |
        | Se carga primero el historial laboral más reciente para mostrar
        | su estado de vigencia calculado sin modificar el dato almacenado.
        |
        */

        $workersQuery = Trabajador::query()
            ->with([
                'historialLaboral' => function ($query): void {
                    $query
                        ->with('obra')
                        ->orderByDesc('fecha_inicio')
                        ->orderByDesc('id');
                },
            ])
            ->when(
                filled($this->workerSearch),
                function (Builder $query): void {
                    $term = '%' . trim($this->workerSearch) . '%';

                    $query->where(
                        function (Builder $workerQuery) use ($term): void {
                            $workerQuery
                                ->where('nt', 'like', $term)
                                ->orWhere('nombre', 'like', $term)
                                ->orWhere(
                                    'apellido_paterno',
                                    'like',
                                    $term
                                )
                                ->orWhere(
                                    'apellido_materno',
                                    'like',
                                    $term
                                )
                                ->orWhere('nss', 'like', $term)
                                ->orWhere('curp', 'like', $term)
                                ->orWhereHas(
                                    'historialLaboral.obra',
                                    function (
                                        Builder $obraQuery
                                    ) use ($term): void {
                                        $obraQuery->where(
                                            'nombre',
                                            'like',
                                            $term
                                        );
                                    }
                                );
                        }
                    );
                }
            )
            ->orderBy('apellido_paterno')
            ->orderBy('apellido_materno')
            ->orderBy('nombre')
            ->orderBy('id');

        /*
        |--------------------------------------------------------------------------
        | Trabajadores disponibles para asociar a una cuenta
        |--------------------------------------------------------------------------
        */

        $currentWorkerId = $this->editingId
            ? User::query()
                ->whereKey($this->editingId)
                ->value('trabajador_id')
            : null;

        $availableWorkers = Trabajador::query()
            ->where(
                function (Builder $query) use ($currentWorkerId): void {
                    $query->whereDoesntHave('usuarioCuenta');

                    if ($currentWorkerId !== null) {
                        $query->orWhere(
                            $query->getModel()->getQualifiedKeyName(),
                            $currentWorkerId
                        );
                    }
                }
            )
            ->orderBy('nombre')
            ->get();

        /*
        |--------------------------------------------------------------------------
        | Seguridad del selector de filas
        |--------------------------------------------------------------------------
        */

        $workerPerPage = in_array(
            $this->workerPerPage,
            [10, 25, 50, 100],
            true
        )
            ? $this->workerPerPage
            : 10;
        $tiposUsuario = TipoUsuarioCh::query()
            ->whereIn('nombre', [User::TIPO_ADMINISTRADOR, User::TIPO_CONSULTA])
            ->orderBy('nombre')
            ->get();

        if ($this->showForm && $this->editingId !== null) {
            $legacyType = User::query()
                ->with('tipoUsuario')
                ->find($this->editingId)
                ?->tipoUsuario;

            if ($legacyType !== null && ! $tiposUsuario->contains('id', $legacyType->id)) {
                $tiposUsuario->push($legacyType);
            }
        }

        return view('livewire.admin.usuarios', [
            'users' => $users,

            'gerencias' => Gerencia::query()
                ->orderBy('nombre')
                ->get(),

            'tiposUsuario' => $tiposUsuario,

            'tiposUsuarioFiltro' => TipoUsuarioCh::query()
                ->orderBy('nombre')
                ->get(),

            'availableWorkers' => $availableWorkers,

            'workers' => $workersQuery->paginate(
                $workerPerPage,
                ['*'],
                'workersPage'
            ),

            'totalUsers' => User::query()->count(),

            'usersByGerencia' => Gerencia::query()
                ->withCount('usuarios')
                ->orderByDesc('usuarios_count')
                ->get(),

            'administratorCount' => User::query()
                ->whereHas(
                    'tipoUsuario',
                    fn (Builder $query) => $query->where(
                        'nombre',
                        User::TIPO_ADMINISTRADOR
                    )
                )
                ->count(),

            'recentUsers' => User::query()
                ->with([
                    'gerencia',
                    'tipoUsuario',
                ])
                ->latest()
                ->limit(5)
                ->get(),

            'withoutWorkerCount' => User::query()
                ->whereNull('trabajador_id')
                ->count(),
        ])->layout('layouts.app');
    }

    private function updateUser(User $user, array $validated): void
    {
        DB::transaction(
            function () use ($user, $validated): void {
                $data = [
                    'name' => $validated['name'],
                    'usuario' => $validated['usuario'],
                    'email' => mb_strtolower(
                        trim($validated['email'])
                    ),
                    'trabajador_id' => $validated['trabajador_id'] ?: null,
                    'gerencia_id' => $validated['gerencia_id'],
                    'tipo_usuario_id' => $validated['tipo_usuario_id'],
                ];

                if (! empty($validated['password'])) {
                    $data['password'] = $validated['password'];
                }

                $user->update($data);

                $user->refresh()->load([
                    'trabajador',
                    'gerencia',
                    'tipoUsuario',
                ]);
            }
        );
    }

    private function clearWorkerAutofill(): void
    {
        foreach (['name', 'email', 'usuario'] as $field) {
            if (
                array_key_exists($field, $this->workerAutofill)
                && $this->form[$field] === $this->workerAutofill[$field]
            ) {
                $this->form[$field] = '';
            }
        }

        $this->workerAutofill = [];
    }

    private function suggestWorkerUsername(Trabajador $worker): string
    {
        $name = trim(implode(' ', array_filter([
            $worker->nombre,
            $worker->apellido_paterno,
            $worker->apellido_materno,
        ])));
        $base = Str::slug($name, '');
        $base = $base !== '' ? $base : 'usuario';

        for ($suffix = 1; ; $suffix++) {
            $suffixText = $suffix === 1 ? '' : (string) $suffix;
            $candidate = mb_substr($base, 0, 20 - mb_strlen($suffixText)).$suffixText;
            $exists = User::query()
                ->whereRaw('LOWER(usuario) = ?', [mb_strtolower($candidate)])
                ->exists();

            if (! $exists) {
                return $candidate;
            }
        }
    }

    private function validateCentralAdminIdentity(array $form): void
    {
        $centralGerenciaId = Gerencia::query()
            ->where('nombre', 'Admin')
            ->value('id');
        $administratorTypeId = TipoUsuarioCh::query()
            ->where('nombre', User::TIPO_ADMINISTRADOR)
            ->value('id');
        $errors = [];

        if (mb_strtolower(trim($form['email'])) !== User::EMAIL_ADMIN_CENTRAL) {
            $errors['form.email'] = 'No puedes cambiar el correo de la cuenta administrativa central.';
        }

        if ($centralGerenciaId === null || (int) $form['gerencia_id'] !== (int) $centralGerenciaId) {
            $errors['form.gerencia_id'] = 'No puedes cambiar la gerencia Admin de la cuenta administrativa central.';
        }

        if ($administratorTypeId === null || (int) $form['tipo_usuario_id'] !== (int) $administratorTypeId) {
            $errors['form.tipo_usuario_id'] = 'No puedes cambiar el tipo Administrador de la cuenta administrativa central.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    private function authorizeAdmin(): void
    {
        abort_unless(
            auth()->user()?->isCentralAdmin(),
            403
        );
    }
}