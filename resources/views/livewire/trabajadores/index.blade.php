<div class="mx-auto max-w-7xl space-y-8 px-4 py-8 sm:px-6 lg:px-8">
    <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-red-900">
                Capital Humano · expediente global
            </p>

            <h1 class="mt-2 text-3xl font-black tracking-tight text-slate-950">
                Trabajadores
            </h1>

            <p class="mt-2 max-w-2xl text-sm text-slate-600">
                Cada persona se registra una sola vez y queda disponible para las gerencias con permiso de consulta.
            </p>
        </div>

        <div class="flex w-full flex-col gap-3 sm:w-auto sm:flex-row sm:items-center">
            @php
                $isRecruitmentUser = auth()->user()->gerencia?->nombre === 'Reclutamiento';
            @endphp
            <a
                href="{{ $isRecruitmentUser ? route('reclutamiento.inicio') : route('inicio') }}"
                class="inline-flex items-center justify-center rounded-xl border border-red-200 bg-white px-5 py-3 text-sm font-bold text-red-900 shadow-sm transition hover:bg-red-50 focus:outline-none focus:ring-4 focus:ring-red-900/10"
            >
                &larr; {{ $isRecruitmentUser ? 'Regresar a Reclutamiento' : 'Regresar a inicio' }}
            </a>

            @if (! $wizardOpen && ! $editingId)
                @can('create', \App\Models\Trabajador::class)
                    <button
                        type="button"
                        wire:click="startNewWorker"
                        class="inline-flex items-center justify-center rounded-xl bg-red-900 px-5 py-3 text-sm font-bold text-white shadow-lg shadow-red-900/20 transition hover:bg-red-800 focus:outline-none focus:ring-4 focus:ring-red-900/20"
                    >
                        Nuevo trabajador
                    </button>
                @endcan
            @endif
        </div>
    </header>

    @if (session('status'))
        <div
            role="status"
            class="rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm font-medium text-emerald-800"
        >
            {{ session('status') }}
        </div>
    @endif

    @if ($wizardOpen)
        @php
            $stepLabels = [
                1 => 'Identificación',
                2 => 'Personal',
                3 => 'Domicilio',
                4 => 'Emergencia',
                5 => 'Escolaridad',
                6 => 'Dependientes',
                7 => 'Laboral',
                8 => 'Foto y revisión',
            ];
        @endphp

        <section class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-xl shadow-slate-900/5">
            <div class="bg-gradient-to-r from-red-950 via-red-900 to-red-800 px-6 py-7 text-white sm:px-8">
                <p class="text-xs font-bold uppercase tracking-[0.2em] text-red-100">
                    Alta global de trabajador
                </p>

                <div class="mt-2 flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <h2 class="text-2xl font-black">
                            Paso {{ $step }} de 8
                        </h2>

                        <p class="mt-1 text-sm text-red-100">
                            {{ $stepLabels[$step] }}
                        </p>
                    </div>

                    <p class="text-sm text-red-100">
                        Los datos se guardan juntos al confirmar.
                    </p>
                </div>
            </div>

            <nav
                aria-label="Pasos del registro"
                class="grid grid-cols-2 gap-2 border-b border-slate-100 bg-slate-50 p-4 sm:grid-cols-4 lg:grid-cols-8"
            >
                @foreach ($stepLabels as $number => $label)
                    <div
                        @if ($number === $step)
                            aria-current="step"
                        @endif
                        class="flex min-h-12 items-center gap-2 rounded-xl px-3 py-2 text-xs font-semibold {{ $number === $step ? 'bg-red-900 text-white shadow-sm' : ($number < $step ? 'bg-red-50 text-red-900' : 'bg-white text-slate-400') }}"
                    >
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full {{ $number === $step ? 'bg-white/15' : ($number < $step ? 'bg-red-100' : 'bg-slate-100') }}">
                            {{ $number }}
                        </span>

                        <span>{{ $label }}</span>
                    </div>
                @endforeach
            </nav>

            <div class="space-y-7 p-5 sm:p-8">
                @if ($step === 1)
                    <div>
                        <h3 class="text-xl font-bold text-slate-900">
                            Identificación
                        </h3>

                        <p class="mt-1 text-sm text-slate-500">
                            Captura los datos reales del registro de trabajador.
                        </p>
                    </div>

                    <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                        <div class="md:col-span-2 xl:col-span-3">
                            <h4 class="text-sm font-bold uppercase tracking-wide text-slate-700">
                                Empresa
                            </h4>

                            <label for="empresa_id" class="field-label mt-2">
                                Empresa correspondiente *
                            </label>

                            <select
                                id="empresa_id"
                                wire:model="form.empresa_id"
                                required
                                class="form-input"
                            >
                                <option value="">Selecciona...</option>

                                @foreach ($empresas as $empresa)
                                    <option value="{{ $empresa->id }}">
                                        {{ $empresa->razon_social }}
                                    </option>
                                @endforeach
                            </select>

                            @error('form.empresa_id')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="nt" class="field-label">
                                NT *
                            </label>

                            <input
                                id="nt"
                                wire:model="form.nt"
                                maxlength="15"
                                required
                                class="form-input"
                            >

                            @error('form.nt')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="nombre" class="field-label">
                                Nombre *
                            </label>

                            <input
                                id="nombre"
                                wire:model="form.nombre"
                                maxlength="100"
                                required
                                class="form-input"
                            >

                            @error('form.nombre')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="apellido_paterno" class="field-label">
                                Apellido paterno *
                            </label>

                            <input
                                id="apellido_paterno"
                                wire:model="form.apellido_paterno"
                                maxlength="100"
                                required
                                class="form-input"
                            >

                            @error('form.apellido_paterno')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="apellido_materno" class="field-label">
                                Apellido materno *
                            </label>

                            <input
                                id="apellido_materno"
                                wire:model="form.apellido_materno"
                                maxlength="100"
                                required
                                class="form-input"
                            >

                            @error('form.apellido_materno')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="sexo" class="field-label">
                                Sexo *
                            </label>

                            <select
                                id="sexo"
                                wire:model="form.sexo"
                                required
                                class="form-input"
                            >
                                <option value="">Selecciona...</option>
                                <option value="hombre">Hombre</option>
                                <option value="mujer">Mujer</option>
                            </select>

                            @error('form.sexo')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="fecha_nacimiento" class="field-label">
                                Fecha de nacimiento *
                            </label>

                            <input
                                id="fecha_nacimiento"
                                type="date"
                                wire:model="form.fecha_nacimiento"
                                required
                                class="form-input"
                            >

                            @error('form.fecha_nacimiento')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="curp" class="field-label">
                                CURP *
                            </label>

                            <input
                                id="curp"
                                wire:model="form.curp"
                                maxlength="18"
                                minlength="18"
                                required
                                class="form-input uppercase"
                            >

                            @error('form.curp')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="nss" class="field-label">
                                NSS *
                            </label>

                            <input
                                id="nss"
                                wire:model="form.nss"
                                maxlength="20"
                                required
                                class="form-input"
                            >

                            @error('form.nss')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="rfc" class="field-label">
                                RFC *
                            </label>

                            <input
                                id="rfc"
                                wire:model="form.rfc"
                                maxlength="13"
                                required
                                class="form-input uppercase"
                            >

                            @error('form.rfc')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="lugar_nacimiento" class="field-label">
                                Lugar de nacimiento *
                            </label>

                            <input
                                id="lugar_nacimiento"
                                type="text"
                                wire:model="form.lugar_nacimiento"
                                maxlength="150"
                                autocomplete="off"
                                required
                                placeholder="Ej. Sombrerete, Zac."
                                class="form-input"
                            >

                            @error('form.lugar_nacimiento')
                                <p class="field-error">
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>

                        <div>
                            <label for="tipo_sangre_id" class="field-label">
                                Tipo de sangre *
                            </label>

                            <select
                                id="tipo_sangre_id"
                                wire:model="form.tipo_sangre_id"
                                required
                                class="form-input"
                            >
                                <option value="">Selecciona...</option>

                                @foreach ($tiposSangre as $tipo)
                                    <option value="{{ $tipo->id }}">
                                        {{ $tipo->nombre }}
                                    </option>
                                @endforeach
                            </select>

                            @error('form.tipo_sangre_id')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                @elseif ($step === 2)
                    <div>
                        <h3 class="text-xl font-bold text-slate-900">
                            Información personal
                        </h3>

                        <p class="mt-1 text-sm text-slate-500">
                            Los campos opcionales pueden permanecer vacíos.
                        </p>
                    </div>

                    <div class="grid gap-5 md:grid-cols-2">
                        <div>
                            <label for="estado_civil_id" class="field-label">
                                Estado civil *
                            </label>

                            <select
                                id="estado_civil_id"
                                wire:model.live="form.estado_civil_id"
                                required
                                class="form-input"
                            >
                                <option value="">Selecciona...</option>

                                @foreach ($estadosCiviles as $estado)
                                    <option value="{{ $estado->id }}">
                                        {{ $estado->nombre }}
                                    </option>
                                @endforeach
                            </select>

                            @error('form.estado_civil_id')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="nombre_conyuge" class="field-label">
                                Nombre del cónyuge
                            </label>

                            <input
                                id="nombre_conyuge"
                                wire:model="form.nombre_conyuge"
                                maxlength="100"
                                class="form-input disabled:cursor-not-allowed disabled:opacity-60"
                                @disabled(! $spouseFieldsEnabled)
                            >

                            @error('form.nombre_conyuge')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="celular" class="field-label">
                                Celular
                            </label>

                            <input
                                id="celular"
                                wire:model="form.celular"
                                maxlength="20"
                                class="form-input"
                            >

                            @error('form.celular')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="telefono" class="field-label">
                                Teléfono
                            </label>

                            <input
                                id="telefono"
                                wire:model="form.telefono"
                                maxlength="20"
                                class="form-input disabled:cursor-not-allowed disabled:opacity-60"
                                @disabled(! $spouseFieldsEnabled)
                            >

                            @error('form.telefono')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="correo" class="field-label">
                                Correo personal
                            </label>

                            <input
                                id="correo"
                                type="email"
                                wire:model="form.correo"
                                maxlength="100"
                                class="form-input"
                            >

                            @error('form.correo')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex items-center gap-3 rounded-xl border border-slate-200 px-4 py-3">
                            <input
                                id="licencia_conducir"
                                type="checkbox"
                                wire:model.live="form.licencia_conducir"
                                class="rounded border-slate-300 text-red-900 focus:ring-red-900"
                            >

                            <label
                                for="licencia_conducir"
                                class="text-sm font-medium text-slate-700"
                            >
                                Tiene licencia de conducir
                            </label>
                        </div>

                        <div>
                            <label for="tipo_licencia" class="field-label">
                                Tipo de licencia
                            </label>

                            <input
                                id="tipo_licencia"
                                wire:model="form.tipo_licencia"
                                maxlength="50"
                                class="form-input disabled:cursor-not-allowed disabled:opacity-60"
                                @disabled(! $licenseTypeEnabled)
                            >

                            @error('form.tipo_licencia')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                @elseif ($step === 3)
                    <div>
                        <h3 class="text-xl font-bold text-slate-900">
                            Domicilio
                        </h3>

                        <p class="mt-1 text-sm text-slate-500">
                            Se registra un único domicilio inicial por trabajador.
                        </p>
                    </div>

                    <div class="grid gap-5 md:grid-cols-2">
                        <div class="md:col-span-2">
                            <label for="direccion" class="field-label">
                                Dirección *
                            </label>

                            <input
                                id="direccion"
                                wire:model="form.direccion"
                                maxlength="200"
                                required
                                class="form-input"
                            >

                            @error('form.direccion')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="colonia" class="field-label">
                                Colonia *
                            </label>

                            <input
                                id="colonia"
                                wire:model="form.colonia"
                                maxlength="100"
                                required
                                class="form-input"
                            >

                            @error('form.colonia')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="municipio" class="field-label">
                                Municipio *
                            </label>

                            <input
                                id="municipio"
                                wire:model="form.municipio"
                                maxlength="100"
                                required
                                class="form-input"
                            >

                            @error('form.municipio')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="cp" class="field-label">
                                Código postal *
                            </label>

                            <input
                                id="cp"
                                inputmode="numeric"
                                wire:model="form.cp"
                                maxlength="5"
                                required
                                class="form-input"
                            >

                            @error('form.cp')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                @elseif ($step === 4)
                    <div>
                        <h3 class="text-xl font-bold text-slate-900">
                            Contacto de emergencia
                        </h3>

                        <p class="mt-1 text-sm text-slate-500">
                            Registra una persona de contacto con su parentesco y teléfono.
                        </p>
                    </div>

                    <div class="grid gap-5 md:grid-cols-2">
                        <div>
                            <label for="parentesco_emergencia" class="field-label">
                                Parentesco *
                            </label>

                            <select
                                id="parentesco_emergencia"
                                wire:model="contacto.parentesco_id"
                                required
                                class="form-input"
                            >
                                <option value="">Selecciona...</option>

                                @foreach ($parentescos as $parentesco)
                                    <option value="{{ $parentesco->id }}">
                                        {{ $parentesco->nombre }}
                                    </option>
                                @endforeach
                            </select>

                            @error('contacto.parentesco_id')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="emergencia_c" class="field-label">
                                Nombre del contacto *
                            </label>

                            <input
                                id="emergencia_c"
                                wire:model="contacto.emergencia_c"
                                maxlength="50"
                                required
                                class="form-input"
                            >

                            @error('contacto.emergencia_c')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="telefono_emergencia" class="field-label">
                                Teléfono de emergencia *
                            </label>

                            <input
                                id="telefono_emergencia"
                                wire:model="contacto.telefono_emergencia"
                                maxlength="50"
                                required
                                class="form-input"
                            >

                            @error('contacto.telefono_emergencia')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                @elseif ($step === 5)
                    <div>
                        <h3 class="text-xl font-bold text-slate-900">
                            Escolaridad
                        </h3>

                        <p class="mt-1 text-sm text-slate-500">
                            Las opciones disponibles corresponden a los valores aceptados por el esquema actual.
                        </p>
                    </div>

                    <div class="grid gap-5 md:grid-cols-2">
                        <div>
                            <label for="escolaridad" class="field-label">
                                Escolaridad *
                            </label>

                            <input
                                id="escolaridad"
                                wire:model="escolaridad.escolaridad"
                                maxlength="100"
                                required
                                class="form-input"
                            >

                            @error('escolaridad.escolaridad')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="profesion" class="field-label">
                                Profesión *
                            </label>

                            <input
                                id="profesion"
                                wire:model="escolaridad.profesion"
                                maxlength="100"
                                required
                                class="form-input"
                            >

                            @error('escolaridad.profesion')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="doc_profecion" class="field-label">
                                Documento de profesión *
                            </label>

                            <input
                                id="doc_profecion"
                                wire:model="escolaridad.doc_profecion"
                                maxlength="100"
                                required
                                class="form-input"
                            >

                            @error('escolaridad.doc_profecion')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="matricula_cp" class="field-label">
                                Matrícula / cédula profesional *
                            </label>

                            <input
                                id="matricula_cp"
                                wire:model="escolaridad.matricula_cp"
                                maxlength="8"
                                required
                                class="form-input"
                            >

                            @error('escolaridad.matricula_cp')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="grado_escolar" class="field-label">
                                Grado escolar *
                            </label>

                            <input
                                id="grado_escolar"
                                wire:model="escolaridad.grado_escolar"
                                maxlength="100"
                                required
                                class="form-input"
                            >

                            @error('escolaridad.grado_escolar')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="estudia" class="field-label">
                                ¿Estudia actualmente? *
                            </label>

                            <select
                                id="estudia"
                                wire:model.live="escolaridad.estudia"
                                required
                                class="form-input"
                            >
                                <option value="">Selecciona...</option>
                                <option value="si">Sí</option>
                                <option value="no">No</option>
                            </select>

                            @error('escolaridad.estudia')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="estudia_algo" class="field-label">
                                ¿Qué estudia?
                            </label>

                            <input
                                id="estudia_algo"
                                wire:model="escolaridad.estudia_algo"
                                maxlength="50"
                                class="form-input disabled:cursor-not-allowed disabled:opacity-60"
                                @disabled(! $currentStudyDetailsEnabled)
                            >

                            @error('escolaridad.estudia_algo')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="becas_escolares" class="field-label">
                                Becas escolares
                            </label>

                            <input
                                id="becas_escolares"
                                wire:model="escolaridad.becas_escolares"
                                maxlength="100"
                                class="form-input disabled:cursor-not-allowed disabled:opacity-60"
                                @disabled(! $currentStudyDetailsEnabled)
                            >

                            @error('escolaridad.becas_escolares')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                @elseif ($step === 6)
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                        <div>
                            <h3 class="text-xl font-bold text-slate-900">
                                Dependientes familiares
                            </h3>

                            <p class="mt-1 text-sm text-slate-500">
                                Puedes registrar ninguno, uno o varios. No se crean dependientes automáticamente.
                            </p>
                        </div>

                        <button
                            type="button"
                            wire:click="addDependent"
                            class="rounded-xl border border-red-200 bg-red-50 px-4 py-2.5 text-sm font-bold text-red-900 transition hover:bg-red-100"
                        >
                            + Agregar dependiente
                        </button>
                    </div>

                    @forelse ($dependientes as $index => $dependiente)
                        <fieldset
                            wire:key="dependiente-{{ $index }}"
                            class="rounded-2xl border border-slate-200 p-5"
                        >
                            <legend class="px-2 text-sm font-bold text-slate-700">
                                Dependiente {{ $index + 1 }}
                            </legend>

                            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                                <div>
                                    <label for="dep-parentesco-{{ $index }}" class="field-label">
                                        Parentesco *
                                    </label>

                                    <select
                                        id="dep-parentesco-{{ $index }}"
                                        wire:model="dependientes.{{ $index }}.parentesco_id"
                                        class="form-input"
                                    >
                                        <option value="">Selecciona...</option>

                                        @foreach ($parentescos as $parentesco)
                                            <option value="{{ $parentesco->id }}">
                                                {{ $parentesco->nombre }}
                                            </option>
                                        @endforeach
                                    </select>

                                    @error("dependientes.$index.parentesco_id")
                                        <p class="field-error">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label for="dep-nombre-{{ $index }}" class="field-label">
                                        Nombre *
                                    </label>

                                    <input
                                        id="dep-nombre-{{ $index }}"
                                        wire:model="dependientes.{{ $index }}.nombre"
                                        maxlength="100"
                                        class="form-input"
                                    >

                                    @error("dependientes.$index.nombre")
                                        <p class="field-error">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label for="dep-apellido-paterno-{{ $index }}" class="field-label">
                                        Apellido paterno *
                                    </label>

                                    <input
                                        id="dep-apellido-paterno-{{ $index }}"
                                        wire:model="dependientes.{{ $index }}.apellido_paterno"
                                        maxlength="100"
                                        class="form-input"
                                    >

                                    @error("dependientes.$index.apellido_paterno")
                                        <p class="field-error">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label for="dep-apellido-materno-{{ $index }}" class="field-label">
                                        Apellido materno
                                    </label>

                                    <input
                                        id="dep-apellido-materno-{{ $index }}"
                                        wire:model="dependientes.{{ $index }}.apellido_materno"
                                        maxlength="100"
                                        class="form-input"
                                    >

                                    @error("dependientes.$index.apellido_materno")
                                        <p class="field-error">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label for="dep-sexo-{{ $index }}" class="field-label">
                                        Sexo *
                                    </label>

                                    <select
                                        id="dep-sexo-{{ $index }}"
                                        wire:model="dependientes.{{ $index }}.sexo"
                                        class="form-input"
                                    >
                                        <option value="">Selecciona...</option>
                                        <option value="hombre">Hombre</option>
                                        <option value="mujer">Mujer</option>
                                    </select>

                                    @error("dependientes.$index.sexo")
                                        <p class="field-error">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label for="dep-curp-{{ $index }}" class="field-label">
                                        CURP *
                                    </label>

                                    <input
                                        id="dep-curp-{{ $index }}"
                                        wire:model="dependientes.{{ $index }}.curp"
                                        maxlength="18"
                                        minlength="18"
                                        class="form-input uppercase"
                                    >

                                    @error("dependientes.$index.curp")
                                        <p class="field-error">{{ $message }}</p>
                                    @enderror
                                </div>

                                <label class="flex items-center gap-3 rounded-xl border border-slate-200 px-4 py-3 text-sm font-medium text-slate-700">
                                    <input
                                        type="checkbox"
                                        wire:model="dependientes.{{ $index }}.es_beneficiario"
                                        class="rounded border-slate-300 text-red-900 focus:ring-red-900"
                                    >

                                    Es beneficiario
                                </label>

                                <div class="flex items-center justify-end md:col-span-2 xl:col-span-2">
                                    <button
                                        type="button"
                                        wire:click="removeDependent({{ $index }})"
                                        class="rounded-lg px-3 py-2 text-sm font-semibold text-red-700 hover:bg-red-50"
                                    >
                                        Quitar dependiente
                                    </button>
                                </div>
                            </div>
                        </fieldset>
                    @empty
                        <div class="rounded-2xl border border-dashed border-slate-300 px-5 py-8 text-center text-sm text-slate-500">
                            No se agregarán dependientes a este expediente.
                        </div>
                    @endforelse

                    @error('dependientes')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                @elseif ($step === 7)
                    <div>
                        <h3 class="text-xl font-bold text-slate-900">
                            Información laboral inicial
                        </h3>

                        <p class="mt-1 text-sm text-slate-500">
                            Esta es la gerencia laboral del historial, distinta de la gerencia de la cuenta que registra.
                        </p>
                    </div>

                    <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                        <div>
                            <label for="hist-gerencia-trabajador" class="field-label">
                                Gerencia organizacional *
                            </label>

                            <select
                                id="hist-gerencia-trabajador"
                                wire:model="historial.gerencia_trabajador_id"
                                required
                                class="form-input"
                            >
                                <option value="">Selecciona...</option>

                                @foreach ($gerenciaTrabajadores as $gerenciaTrabajador)
                                    <option value="{{ $gerenciaTrabajador->id }}">
                                        {{ $gerenciaTrabajador->nombre }}
                                    </option>
                                @endforeach
                            </select>

                            @error('historial.gerencia_trabajador_id')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="hist-departamento" class="field-label">
                                Departamento *
                            </label>

                            <select
                                id="hist-departamento"
                                wire:model="historial.departamento_id"
                                required
                                class="form-input"
                            >
                                <option value="">Selecciona...</option>

                                @foreach ($departamentos as $departamento)
                                    <option value="{{ $departamento->id }}">
                                        {{ $departamento->nombre }}
                                    </option>
                                @endforeach
                            </select>

                            @error('historial.departamento_id')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="hist-puesto" class="field-label">
                                Puesto *
                            </label>

                            <select
                                id="hist-puesto"
                                wire:model="historial.puesto_id"
                                required
                                class="form-input"
                            >
                                <option value="">Selecciona...</option>

                                @foreach ($puestos as $puesto)
                                    <option value="{{ $puesto->id }}">
                                        {{ $puesto->nombre }}
                                    </option>
                                @endforeach
                            </select>

                            @error('historial.puesto_id')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="hist-obra" class="field-label">
                                Obra *
                            </label>

                            <select
                                id="hist-obra"
                                wire:model="historial.obra_id"
                                required
                                class="form-input"
                            >
                                <option value="">Selecciona...</option>

                                @foreach ($obras as $obra)
                                    <option value="{{ $obra->id }}">
                                        {{ $obra->nombre }}
                                    </option>
                                @endforeach
                            </select>

                            @error('historial.obra_id')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="hist-fecha-inicio" class="field-label">
                                Fecha de inicio *
                            </label>

                            <input
                                id="hist-fecha-inicio"
                                type="date"
                                wire:model="historial.fecha_inicio"
                                required
                                class="form-input"
                            >

                            @error('historial.fecha_inicio')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="hist-fecha-fin" class="field-label">
                                Fecha de fin
                            </label>

                            <input
                                id="hist-fecha-fin"
                                type="date"
                                wire:model="historial.fecha_fin"
                                class="form-input"
                            >

                            @error('historial.fecha_fin')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="salario_base" class="field-label">
                                Salario base *
                            </label>

                            <input
                                id="salario_base"
                                type="number"
                                step="0.01"
                                wire:model="historial.salario_base"
                                required
                                class="form-input"
                            >

                            @error('historial.salario_base')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="salario_diario" class="field-label">
                                Salario diario *
                            </label>

                            <input
                                id="salario_diario"
                                type="number"
                                step="0.01"
                                wire:model="historial.salario_diario"
                                required
                                class="form-input"
                            >

                            @error('historial.salario_diario')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="registro_patronal" class="field-label">
                                Registro patronal *
                            </label>

                            <input
                                id="registro_patronal"
                                wire:model="historial.registro_patronal"
                                maxlength="100"
                                required
                                class="form-input"
                            >

                            @error('historial.registro_patronal')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="correo_laboral" class="field-label">
                                Correo laboral
                            </label>

                            <input
                                id="correo_laboral"
                                type="email"
                                wire:model="historial.correo_laboral"
                                maxlength="100"
                                class="form-input"
                            >

                            @error('historial.correo_laboral')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                @else
                    <div>
                        <h3 class="text-xl font-bold text-slate-900">
                            Foto y revisión
                        </h3>

                        <p class="mt-1 text-sm text-slate-500">
                            La foto se almacena en el disco público de Laravel. Revisa los datos antes de crear el expediente.
                        </p>
                    </div>

                    <div class="grid gap-6 lg:grid-cols-[15rem_minmax(0,1fr)]">
                        <div class="space-y-3">
                            <label for="foto" class="field-label">
                                Fotografía del trabajador *
                            </label>

                            <input
                                id="foto"
                                type="file"
                                wire:model="foto"
                                accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-red-50 file:px-4 file:py-2 file:font-semibold file:text-red-900"
                            >

                            <p class="text-xs text-slate-500">
                                JPG, JPEG, PNG o WEBP. Máximo 5 MB.
                            </p>

                            @error('foto')
                                <p class="field-error">{{ $message }}</p>
                            @enderror

                            <div
                                wire:loading
                                wire:target="foto"
                                class="text-sm font-medium text-slate-500"
                            >
                                Cargando fotografía...
                            </div>

                            @if ($foto && $foto->isPreviewable())
                                <img
                                    src="{{ $foto->temporaryUrl() }}"
                                    alt="Vista previa de la fotografía del trabajador"
                                    class="aspect-square w-full rounded-2xl border border-slate-200 object-cover shadow-sm"
                                >
                            @else
                                <div class="flex aspect-square items-center justify-center rounded-2xl border border-dashed border-slate-300 bg-slate-50 text-sm text-slate-400">
                                    {{ $foto ? 'El archivo seleccionado no permite vista previa.' : 'Vista previa' }}
                                </div>
                            @endif
                        </div>

                        <div class="space-y-5">
                            <section class="rounded-2xl border border-slate-200 p-5">
                                <h4 class="font-bold text-slate-900">
                                    Identificación
                                </h4>

                                <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
                                    <div>
                                        <dt class="text-slate-500">Nombre completo</dt>
                                        <dd class="font-semibold">
                                            {{ trim($form['nombre'].' '.$form['apellido_paterno'].' '.$form['apellido_materno']) ?: '—' }}
                                        </dd>
                                    </div>

                                    <div>
                                        <dt class="text-slate-500">NT</dt>
                                        <dd class="font-semibold">
                                            {{ $form['nt'] ?: '—' }}
                                        </dd>
                                    </div>

                                    <div>
                                        <dt class="text-slate-500">CURP</dt>
                                        <dd class="font-semibold">
                                            {{ $form['curp'] ?: '—' }}
                                        </dd>
                                    </div>

                                    <div>
                                        <dt class="text-slate-500">NSS</dt>
                                        <dd class="font-semibold">
                                            {{ $form['nss'] ?: '—' }}
                                        </dd>
                                    </div>

                                    <div>
                                        <dt class="text-slate-500">RFC</dt>
                                        <dd class="font-semibold">
                                            {{ $form['rfc'] ?: '—' }}
                                        </dd>
                                    </div>

                                    <div>
                                        <dt class="text-slate-500">Nacimiento</dt>
                                        <dd class="font-semibold">
                                            {{ $form['fecha_nacimiento'] ?: '—' }}
                                        </dd>
                                    </div>

                                    <div>
                                        <dt class="text-slate-500">Lugar de nacimiento</dt>
                                        <dd class="font-semibold">
                                            {{ $form['lugar_nacimiento'] ?: '—' }}
                                        </dd>
                                    </div>

                                    <div>
                                        <dt class="text-slate-500">Tipo de sangre</dt>
                                        <dd class="font-semibold">
                                            {{ $tiposSangre->firstWhere('id', (int) $form['tipo_sangre_id'])?->nombre ?? '—' }}
                                        </dd>
                                    </div>
                                </dl>
                            </section>

                            <section class="rounded-2xl border border-slate-200 p-5">
                                <h4 class="font-bold text-slate-900">
                                    Información personal y domicilio
                                </h4>

                                <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
                                    <div>
                                        <dt class="text-slate-500">Estado civil</dt>
                                        <dd class="font-semibold">
                                            {{ $estadosCiviles->firstWhere('id', (int) $form['estado_civil_id'])?->nombre ?? '—' }}
                                        </dd>
                                    </div>

                                    <div>
                                        <dt class="text-slate-500">Celular</dt>
                                        <dd class="font-semibold">
                                            {{ $form['celular'] ?: '—' }}
                                        </dd>
                                    </div>

                                    <div>
                                        <dt class="text-slate-500">Correo</dt>
                                        <dd class="font-semibold">
                                            {{ $form['correo'] ?: '—' }}
                                        </dd>
                                    </div>

                                    <div>
                                        <dt class="text-slate-500">Domicilio</dt>
                                        <dd class="font-semibold">
                                            {{ trim($form['direccion'].', '.$form['colonia'].', '.$form['municipio'].' '.$form['cp'], ', ') ?: '—' }}
                                        </dd>
                                    </div>
                                </dl>
                            </section>

                            <section class="rounded-2xl border border-slate-200 p-5">
                                <h4 class="font-bold text-slate-900">
                                    Contacto de emergencia y escolaridad
                                </h4>

                                <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
                                    <div>
                                        <dt class="text-slate-500">Contacto</dt>
                                        <dd class="font-semibold">
                                            {{ $contacto['emergencia_c'] ?: '—' }}
                                            ·
                                            {{ $contacto['telefono_emergencia'] ?: '—' }}
                                        </dd>
                                    </div>

                                    <div>
                                        <dt class="text-slate-500">Parentesco</dt>
                                        <dd class="font-semibold">
                                            {{ $parentescos->firstWhere('id', (int) $contacto['parentesco_id'])?->nombre ?? '—' }}
                                        </dd>
                                    </div>

                                    <div>
                                        <dt class="text-slate-500">Escolaridad</dt>
                                        <dd class="font-semibold">
                                            {{ $escolaridad['escolaridad'] ?: '—' }}
                                            ·
                                            {{ $escolaridad['grado_escolar'] ?: '—' }}
                                        </dd>
                                    </div>

                                    <div>
                                        <dt class="text-slate-500">Profesión</dt>
                                        <dd class="font-semibold">
                                            {{ $escolaridad['profesion'] ?: '—' }}
                                        </dd>
                                    </div>
                                </dl>
                            </section>

                            <section class="rounded-2xl border border-slate-200 p-5">
                                <h4 class="font-bold text-slate-900">
                                    Dependientes familiares
                                </h4>

                                @if ($dependientes === [])
                                    <p class="mt-3 text-sm text-slate-500">
                                        Ninguno.
                                    </p>
                                @else
                                    <ul class="mt-3 space-y-2 text-sm">
                                        @foreach ($dependientes as $dependiente)
                                            <li>
                                                {{ trim($dependiente['nombre'].' '.$dependiente['apellido_paterno'].' '.$dependiente['apellido_materno']) }}
                                                ·
                                                {{ $dependiente['curp'] }}
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </section>

                            <section class="rounded-2xl border border-slate-200 p-5">
                                <h4 class="font-bold text-slate-900">
                                    Historial laboral inicial
                                </h4>

                                <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
                                    <div>
                                        <dt class="text-slate-500">Gerencia organizacional</dt>
                                        <dd class="font-semibold">
                                            {{ $gerenciaTrabajadores->firstWhere('id', (int) $historial['gerencia_trabajador_id'])?->nombre ?? '—' }}
                                        </dd>
                                    </div>

                                    <div>
                                        <dt class="text-slate-500">Departamento</dt>
                                        <dd class="font-semibold">
                                            {{ $departamentos->firstWhere('id', (int) $historial['departamento_id'])?->nombre ?? '—' }}
                                        </dd>
                                    </div>

                                    <div>
                                        <dt class="text-slate-500">Puesto</dt>
                                        <dd class="font-semibold">
                                            {{ $puestos->firstWhere('id', (int) $historial['puesto_id'])?->nombre ?? '—' }}
                                        </dd>
                                    </div>

                                    <div>
                                        <dt class="text-slate-500">Obra</dt>
                                        <dd class="font-semibold">
                                            {{ $obras->firstWhere('id', (int) $historial['obra_id'])?->nombre ?? '—' }}
                                        </dd>
                                    </div>

                                    <div>
                                        <dt class="text-slate-500">Fecha de inicio</dt>
                                        <dd class="font-semibold">
                                            {{ $historial['fecha_inicio'] ?: '—' }}
                                        </dd>
                                    </div>

                                    <div>
                                        <dt class="text-slate-500">Salario base / diario</dt>
                                        <dd class="font-semibold">
                                            {{ $historial['salario_base'] ?: '—' }}
                                            /
                                            {{ $historial['salario_diario'] ?: '—' }}
                                        </dd>
                                    </div>
                                </dl>
                            </section>

                            <p class="rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-600">
                                El contrato queda para captura posterior desde el expediente o Nóminas. No se crearán vacaciones, incapacidades, cursos, sanciones, evaluaciones ni asignaciones vacías.
                            </p>
                        </div>
                    </div>
                @endif

                <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-6 sm:flex-row sm:items-center sm:justify-between">
                    <button
                        type="button"
                        wire:click="cancelWizard"
                        class="rounded-xl border border-slate-300 px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50"
                    >
                        Cancelar
                    </button>

                    <div class="flex flex-col-reverse gap-3 sm:flex-row">
                        @if ($step > 1)
                            <button
                                type="button"
                                wire:click="previousStep"
                                class="rounded-xl border border-slate-300 px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50"
                            >
                                Anterior
                            </button>
                        @endif

                        @if ($step < 8)
                            <button
                                type="button"
                                wire:click="nextStep"
                                class="rounded-xl bg-red-900 px-6 py-3 text-sm font-bold text-white shadow-lg shadow-red-900/15 transition hover:bg-red-800"
                            >
                                Siguiente
                            </button>
                        @else
                            <button
                                type="button"
                                wire:click="registerWorker"
                                wire:loading.attr="disabled"
                                wire:target="registerWorker,foto"
                                class="rounded-xl bg-red-900 px-6 py-3 text-sm font-bold text-white shadow-lg shadow-red-900/15 transition hover:bg-red-800 disabled:cursor-wait disabled:opacity-60"
                            >
                                <span wire:loading.remove wire:target="registerWorker">
                                    Registrar trabajador
                                </span>

                                <span wire:loading wire:target="registerWorker">
                                    Guardando expediente...
                                </span>
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        </section>
    @elseif ($editingId)
        <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-xl shadow-slate-900/5 sm:p-8">
            <div class="mb-6">
                <h2 class="text-xl font-bold text-slate-900">
                    Editar datos del trabajador
                </h2>

                <p class="mt-1 text-sm text-slate-500">
                    Los cambios respetan las reglas de actualización del trabajador y sus relaciones de uno a uno.
                </p>
            </div>

            <form wire:submit="saveEdit" class="space-y-7">
                <fieldset class="grid gap-4 md:grid-cols-3">
                    <legend class="mb-3 font-semibold text-slate-800">
                        Identificación
                    </legend>

                    @foreach ([
                        'nt' => ['NT', 15],
                        'nombre' => ['Nombre', 100],
                        'apellido_paterno' => ['Apellido paterno', 100],
                        'apellido_materno' => ['Apellido materno', 100],
                        'curp' => ['CURP', 18],
                        'nss' => ['NSS', 20],
                        'rfc' => ['RFC', 13],
                    ] as $field => [$label, $max])
                        <div>
                            <label for="edit-{{ $field }}" class="field-label">
                                {{ $label }}
                            </label>

                            <input
                                id="edit-{{ $field }}"
                                wire:model="form.{{ $field }}"
                                maxlength="{{ $max }}"
                                class="form-input"
                            >

                            @error('form.'.$field)
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>
                    @endforeach

                    <div>
                        <label for="edit-sexo" class="field-label">
                            Sexo
                        </label>

                        <select
                            id="edit-sexo"
                            wire:model="form.sexo"
                            class="form-input"
                        >
                            <option value="">Selecciona...</option>
                            <option value="hombre">Hombre</option>
                            <option value="mujer">Mujer</option>
                        </select>

                        @error('form.sexo')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="edit-fecha-nacimiento" class="field-label">
                            Fecha de nacimiento
                        </label>

                        <input
                            id="edit-fecha-nacimiento"
                            type="date"
                            wire:model="form.fecha_nacimiento"
                            class="form-input"
                        >

                        @error('form.fecha_nacimiento')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="edit-lugar-nacimiento" class="field-label">
                            Lugar de nacimiento
                        </label>

                        <input
                            id="edit-lugar-nacimiento"
                            type="text"
                            wire:model="form.lugar_nacimiento"
                            maxlength="150"
                            autocomplete="off"
                            placeholder="Ej. Sombrerete, Zac."
                            class="form-input"
                        >

                        @error('form.lugar_nacimiento')
                            <p class="field-error">
                                {{ $message }}
                            </p>
                        @enderror
                    </div>

                    <div>
                        <label for="edit-sangre" class="field-label">
                            Tipo de sangre
                        </label>

                        <select
                            id="edit-sangre"
                            wire:model="form.tipo_sangre_id"
                            class="form-input"
                        >
                            <option value="">Selecciona...</option>

                            @foreach ($tiposSangre as $tipo)
                                <option value="{{ $tipo->id }}">
                                    {{ $tipo->nombre }}
                                </option>
                            @endforeach
                        </select>

                        @error('form.tipo_sangre_id')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>
                </fieldset>

                <fieldset class="grid gap-4 md:grid-cols-3">
                    <legend class="mb-3 font-semibold text-slate-800">
                        Información personal y domicilio
                    </legend>

                    <div>
                        <label for="edit-estado-civil" class="field-label">
                            Estado civil
                        </label>

                        <select
                            id="edit-estado-civil"
                            wire:model="form.estado_civil_id"
                            class="form-input"
                        >
                            <option value="">Selecciona...</option>

                            @foreach ($estadosCiviles as $estado)
                                <option value="{{ $estado->id }}">
                                    {{ $estado->nombre }}
                                </option>
                            @endforeach
                        </select>

                        @error('form.estado_civil_id')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="edit-celular" class="field-label">
                            Celular
                        </label>

                        <input
                            id="edit-celular"
                            wire:model="form.celular"
                            maxlength="20"
                            class="form-input"
                        >

                        @error('form.celular')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="edit-telefono" class="field-label">
                            Teléfono
                        </label>

                        <input
                            id="edit-telefono"
                            wire:model="form.telefono"
                            maxlength="20"
                            class="form-input"
                        >

                        @error('form.telefono')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="edit-correo" class="field-label">
                            Correo personal
                        </label>

                        <input
                            id="edit-correo"
                            type="email"
                            wire:model="form.correo"
                            maxlength="100"
                            class="form-input"
                        >

                        @error('form.correo')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="edit-conyuge" class="field-label">
                            Nombre del cónyuge
                        </label>

                        <input
                            id="edit-conyuge"
                            wire:model="form.nombre_conyuge"
                            maxlength="100"
                            class="form-input"
                        >

                        @error('form.nombre_conyuge')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="edit-tipo-licencia" class="field-label">
                            Tipo de licencia
                        </label>

                        <input
                            id="edit-tipo-licencia"
                            wire:model="form.tipo_licencia"
                            maxlength="50"
                            class="form-input"
                        >

                        @error('form.tipo_licencia')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <label class="flex items-center gap-3 rounded-xl border border-slate-200 px-4 py-3 text-sm font-medium text-slate-700">
                        <input
                            type="checkbox"
                            wire:model="form.licencia_conducir"
                            class="rounded border-slate-300 text-red-900 focus:ring-red-900"
                        >

                        Tiene licencia de conducir
                    </label>

                    <div class="md:col-span-2">
                        <label for="edit-direccion" class="field-label">
                            Dirección
                        </label>

                        <input
                            id="edit-direccion"
                            wire:model="form.direccion"
                            maxlength="200"
                            class="form-input"
                        >

                        @error('form.direccion')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="edit-colonia" class="field-label">
                            Colonia
                        </label>

                        <input
                            id="edit-colonia"
                            wire:model="form.colonia"
                            maxlength="100"
                            class="form-input"
                        >

                        @error('form.colonia')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="edit-municipio" class="field-label">
                            Municipio
                        </label>

                        <input
                            id="edit-municipio"
                            wire:model="form.municipio"
                            maxlength="100"
                            class="form-input"
                        >

                        @error('form.municipio')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="edit-cp" class="field-label">
                            Código postal
                        </label>

                        <input
                            id="edit-cp"
                            wire:model="form.cp"
                            maxlength="5"
                            class="form-input"
                        >

                        @error('form.cp')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>
                </fieldset>

                <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <button
                        type="button"
                        wire:click="cancelEdit"
                        class="rounded-xl border border-slate-300 px-5 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50"
                    >
                        Cancelar
                    </button>

                    <button
                        type="submit"
                        class="rounded-xl bg-red-900 px-6 py-3 text-sm font-bold text-white hover:bg-red-800"
                    >
                        Guardar cambios
                    </button>
                </div>
            </form>
        </section>
    @endif

    @if (! $wizardOpen)
        <section class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-xl shadow-slate-900/5">
            <div class="flex flex-col gap-4 border-b border-slate-100 px-5 py-6 sm:flex-row sm:items-end sm:justify-between sm:px-7">
                <div>
                    <h2 class="text-xl font-bold text-slate-950">
                        Expedientes registrados
                    </h2>

                    <p class="mt-1 text-sm text-slate-500">
                        Directorio global de trabajadores disponibles según las Policies.
                    </p>
                </div>

                <input
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Buscar por NT, nombre, CURP, NSS o lugar"
                    aria-label="Buscar trabajadores"
                    class="w-full rounded-xl border-slate-200 px-4 py-3 text-sm sm:max-w-sm"
                >
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-bold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-5 py-3">NT</th>
                            <th scope="col" class="px-5 py-3">Nombre</th>
                            <th scope="col" class="px-5 py-3">Lugar de nacimiento</th>
                            <th scope="col" class="px-5 py-3">Tipo de sangre</th>
                            <th scope="col" class="px-5 py-3 text-right">Acciones</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100">
                        @forelse ($trabajadores as $trabajador)
                            <tr
                                wire:key="trabajador-{{ $trabajador->id }}"
                                class="hover:bg-slate-50/70"
                            >
                                <td class="px-5 py-4 font-semibold text-slate-800">
                                    {{ $trabajador->nt }}
                                </td>

                                <td class="px-5 py-4 text-slate-700">
                                    {{ trim($trabajador->nombre.' '.$trabajador->apellido_paterno.' '.$trabajador->apellido_materno) }}
                                </td>

                                <td class="px-5 py-4 text-slate-600">
                                    {{ $trabajador->lugar_nacimiento ?: '—' }}
                                </td>

                                <td class="px-5 py-4 text-slate-600">
                                    {{ $trabajador->tipoSangre?->nombre ?? '—' }}
                                </td>

                                <td class="px-5 py-4">
                                    <div class="flex flex-wrap justify-end gap-3">
                                        @can('view', $trabajador)
                                            <a
                                                href="{{ route('trabajadores.expediente', $trabajador) }}"
                                                class="font-semibold text-red-900 hover:text-red-700"
                                            >
                                                Abrir expediente
                                            </a>
                                        @endcan

                                        @can('update', $trabajador)
                                            <button
                                                type="button"
                                                wire:click="edit({{ $trabajador->id }})"
                                                class="font-semibold text-slate-600 hover:text-slate-900"
                                            >
                                                Editar
                                            </button>
                                        @endcan

                                        @can('delete', $trabajador)
                                            <button
                                                type="button"
                                                wire:click="delete({{ $trabajador->id }})"
                                                wire:confirm="¿Dar de baja a este trabajador?"
                                                class="font-semibold text-red-700 hover:text-red-900"
                                            >
                                                Dar de baja
                                            </button>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td
                                    colspan="5"
                                    class="px-5 py-12 text-center text-slate-500"
                                >
                                    No hay trabajadores registrados.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="border-t border-slate-100 px-5 py-4">
                {{ $trabajadores->links() }}
            </div>
        </section>
    @endif
</div>