<div class="relative min-h-screen overflow-hidden bg-slate-50">
    <div aria-hidden="true" class="pointer-events-none absolute inset-0 overflow-hidden">
        <div class="absolute -right-52 -top-72 h-[520px] w-[520px] rotate-45 bg-red-950"></div>
        <div class="absolute -right-28 -top-60 h-[480px] w-[480px] rotate-45 border-2 border-red-700/15"></div>
        <div class="absolute -bottom-72 -left-56 h-[520px] w-[520px] rotate-45 bg-red-950/95"></div>
        <div class="absolute left-[42%] top-[25%] h-72 w-72 rotate-45 border border-slate-200/60"></div>
    </div>

    <div class="relative mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
        <nav aria-label="Navegación" class="flex flex-wrap items-center gap-x-5 gap-y-2 text-sm font-semibold">
            <a href="{{ $backUrl }}" class="text-red-900 transition hover:text-red-700">
                &larr; {{ $backLabel }}
            </a>
        </nav>

        @if (session('status'))
            <div role="status" class="rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm font-semibold text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        <header class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-xl shadow-slate-900/5">
            <div class="bg-gradient-to-r from-red-950 via-red-900 to-red-800 px-6 py-7 text-white sm:px-8">
                <div class="flex flex-col gap-6 sm:flex-row sm:items-center">
                    <div class="relative h-28 w-28 shrink-0">
                        @if ($photoUrl)
                            <img
                                src="{{ $photoUrl }}"
                                alt="Fotografía de {{ $trabajador->nombre }} {{ $trabajador->apellido_paterno }}"
                                onerror="this.hidden = true; this.nextElementSibling.hidden = false"
                                class="absolute inset-0 h-full w-full rounded-2xl border-2 border-white/30 object-cover shadow-lg"
                            >
                        @endif
                        <div @if ($photoUrl) hidden @endif class="absolute inset-0 flex items-center justify-center rounded-2xl border border-white/25 bg-white/10 px-2 text-center text-sm font-semibold text-red-50">
                            Sin fotografía
                        </div>
                    </div>

                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-bold uppercase tracking-[0.2em] text-red-100">
                            Capital Humano · expediente global
                        </p>
                        <h1 class="mt-2 text-2xl font-black tracking-tight sm:text-3xl">
                            {{ trim($trabajador->nombre.' '.$trabajador->apellido_paterno.' '.$trabajador->apellido_materno) }}
                        </h1>
                        <p class="mt-2 text-sm text-red-100">
                            NT: {{ $trabajador->nt }}
                            @if ($canViewPersonalData)
                                <span class="mx-2 text-white/40">·</span>
                                CURP: {{ $trabajador->curp ?: '—' }}
                            @endif
                        </p>
                    </div>

                </div>
            </div>
        </header>

        @if ($editingInformation)
            <section class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-xl shadow-slate-900/5">
                <div class="border-b border-slate-100 px-6 py-5 sm:px-8">
                    <p class="text-xs font-bold uppercase tracking-[0.2em] text-red-800">Expediente</p>
                    <h2 class="mt-1 text-2xl font-black text-slate-950">
                        Editar {{ $activeSection['label'] }}
                    </h2>
                    <p class="mt-2 text-sm text-slate-500">Los cambios se aplicarán únicamente a esta sección.</p>
                </div>

                <form wire:submit="saveInformation" class="space-y-8 p-6 sm:p-8">
                    @if ($editingInformationSection === 'datos-generales')
                    <fieldset>
                        <legend class="mb-4 text-lg font-bold text-red-950">Datos generales</legend>
                        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach ([
                                'nt' => ['Número de trabajador', 15],
                                'nombre' => ['Nombre', 100],
                                'apellido_paterno' => ['Apellido paterno', 100],
                                'apellido_materno' => ['Apellido materno', 100],
                                'curp' => ['CURP', 18],
                                'nss' => ['NSS', 20],
                                'rfc' => ['RFC', 13],
                            ] as $field => [$label, $max])
                                <label>
                                    <span class="text-sm font-semibold text-slate-700">{{ $label }}</span>
                                    <input wire:model="editForm.{{ $field }}" maxlength="{{ $max }}" class="form-input mt-2 w-full">
                                    @error('editForm.'.$field)<span class="field-error">{{ $message }}</span>@enderror
                                </label>
                            @endforeach

                            <label>
                                <span class="text-sm font-semibold text-slate-700">Sexo</span>
                                <select wire:model="editForm.sexo" class="form-input mt-2 w-full">
                                    <option value="">Selecciona...</option>
                                    <option value="hombre">Hombre</option>
                                    <option value="mujer">Mujer</option>
                                </select>
                                @error('editForm.sexo')<span class="field-error">{{ $message }}</span>@enderror
                            </label>

                            <label>
                                <span class="text-sm font-semibold text-slate-700">Fecha de nacimiento</span>
                                <input type="date" wire:model="editForm.fecha_nacimiento" class="form-input mt-2 w-full">
                                @error('editForm.fecha_nacimiento')<span class="field-error">{{ $message }}</span>@enderror
                            </label>

                            <label>
                                <span class="text-sm font-semibold text-slate-700">Lugar de nacimiento</span>
                                <input wire:model="editForm.lugar_nacimiento" maxlength="150" class="form-input mt-2 w-full">
                                @error('editForm.lugar_nacimiento')<span class="field-error">{{ $message }}</span>@enderror
                            </label>

                            <label>
                                <span class="text-sm font-semibold text-slate-700">Tipo de sangre</span>
                                <select wire:model="editForm.tipo_sangre_id" class="form-input mt-2 w-full">
                                    <option value="">Selecciona...</option>
                                    @foreach ($tiposSangre as $tipo)
                                        <option value="{{ $tipo->id }}">{{ $tipo->nombre }}</option>
                                    @endforeach
                                </select>
                                @error('editForm.tipo_sangre_id')<span class="field-error">{{ $message }}</span>@enderror
                            </label>

                            <label class="sm:col-span-2 lg:col-span-1">
                                <span class="text-sm font-semibold text-slate-700">Fotografía</span>
                                <input type="file" wire:model="editPhoto" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" class="form-input mt-2 w-full">
                                <span class="mt-1 block text-xs text-slate-500">JPG, JPEG, PNG o WEBP · máximo 5 MB.</span>
                                @error('editPhoto')<span class="field-error">{{ $message }}</span>@enderror
                                <div class="mt-3">
                                    @if ($editPhoto)
                                        <p class="mb-2 text-xs font-semibold text-slate-600">Vista previa · reemplazar fotografía</p>
                                        <img src="{{ $editPhoto->temporaryUrl() }}" alt="Vista previa de fotografía" class="h-28 w-28 rounded-xl border border-slate-200 object-cover">
                                    @elseif ($editPhotoUrl)
                                        <p class="mb-2 text-xs font-semibold text-slate-600">Fotografía actual</p>
                                        <img src="{{ $editPhotoUrl }}" alt="Fotografía actual del trabajador" class="h-28 w-28 rounded-xl border border-slate-200 object-cover">
                                        <p class="mt-2 text-xs text-slate-500">Reemplazar fotografía</p>
                                    @else
                                        <div class="flex h-28 w-28 items-center justify-center rounded-xl border border-dashed border-slate-300 bg-slate-50 px-2 text-center text-xs font-semibold text-slate-400">
                                            Sin fotografía
                                        </div>
                                    @endif
                                </div>
                            </label>
                        </div>
                    </fieldset>
                    @endif

                    @if ($editingInformationSection === 'informacion-personal')
                    <fieldset class="border-t border-slate-100 pt-7">
                        <legend class="mb-4 text-lg font-bold text-red-950">Información personal</legend>
                        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            <label>
                                <span class="text-sm font-semibold text-slate-700">Estado civil</span>
                                <select wire:model="editForm.estado_civil_id" class="form-input mt-2 w-full">
                                    <option value="">Selecciona...</option>
                                    @foreach ($estadosCiviles as $estado)
                                        <option value="{{ $estado->id }}">{{ $estado->nombre }}</option>
                                    @endforeach
                                </select>
                                @error('editForm.estado_civil_id')<span class="field-error">{{ $message }}</span>@enderror
                            </label>

                            @foreach ([
                                'nombre_conyuge' => ['Nombre del cónyuge', 100],
                                'celular' => ['Celular', 20],
                                'telefono' => ['Teléfono', 20],
                                'correo' => ['Correo personal', 100],
                                'tipo_licencia' => ['Tipo de licencia', 50],
                            ] as $field => [$label, $max])
                                <label>
                                    <span class="text-sm font-semibold text-slate-700">{{ $label }}</span>
                                    <input wire:model="editForm.{{ $field }}" maxlength="{{ $max }}" class="form-input mt-2 w-full">
                                    @error('editForm.'.$field)<span class="field-error">{{ $message }}</span>@enderror
                                </label>
                            @endforeach

                            <label class="flex items-center gap-3 self-end rounded-xl border border-slate-200 px-4 py-3">
                                <input type="checkbox" wire:model="editForm.licencia_conducir" class="rounded border-slate-300 text-red-900 focus:ring-red-800">
                                <span class="text-sm font-semibold text-slate-700">Licencia de conducir</span>
                            </label>
                        </div>
                    </fieldset>
                    @endif

                    @if ($editingInformationSection === 'domicilio')
                    <fieldset class="border-t border-slate-100 pt-7">
                        <legend class="mb-4 text-lg font-bold text-red-950">Domicilio</legend>
                        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                            @foreach ([
                                'direccion' => ['Dirección', 200],
                                'colonia' => ['Colonia', 100],
                                'municipio' => ['Municipio', 100],
                                'cp' => ['Código postal', 5],
                            ] as $field => [$label, $max])
                                <label>
                                    <span class="text-sm font-semibold text-slate-700">{{ $label }}</span>
                                    <input wire:model="editForm.{{ $field }}" maxlength="{{ $max }}" class="form-input mt-2 w-full">
                                    @error('editForm.'.$field)<span class="field-error">{{ $message }}</span>@enderror
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                    @endif

                    <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-6 sm:flex-row sm:justify-end">
                        <button type="button" wire:click="cancelInformationEdit" class="rounded-xl border border-slate-300 px-5 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                            Cancelar
                        </button>
                        <button type="submit" wire:loading.attr="disabled" class="rounded-xl bg-red-900 px-6 py-3 text-sm font-bold text-white shadow-lg shadow-red-900/15 hover:bg-red-800 disabled:opacity-60">
                            Guardar cambios
                        </button>
                    </div>
                </form>
            </section>
        @else
            <div class="grid gap-6 lg:grid-cols-[16rem_minmax(0,1fr)]">
                <nav aria-label="Secciones del expediente" class="h-fit rounded-3xl border border-slate-200 bg-white p-4 shadow-lg shadow-slate-900/5">
                    <h2 class="px-3 py-2 text-xs font-bold uppercase tracking-[0.18em] text-slate-400">Secciones</h2>
                    <div class="flex gap-2 overflow-x-auto pb-2 lg:flex-col lg:overflow-visible">
                        @foreach ($sections as $key => $navigationSection)
                            <button
                                type="button"
                                wire:click="selectSection('{{ $key }}')"
                                @if ($key === $currentSectionKey) aria-current="page" @endif
                                class="shrink-0 rounded-xl px-3 py-2.5 text-left text-sm font-semibold transition {{ $key === $currentSectionKey ? 'bg-red-900 text-white shadow-md shadow-red-900/15' : 'text-slate-600 hover:bg-red-50 hover:text-red-900' }}"
                            >
                                {{ $navigationSection['label'] }}
                            </button>
                        @endforeach
                    </div>
                </nav>

                <section class="min-w-0 overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-xl shadow-slate-900/5">
                    <div class="flex flex-col gap-4 border-b border-slate-100 px-6 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-8">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-[0.18em] text-red-800">Expediente · {{ $trabajador->nt }}</p>
                            <h2 class="mt-1 text-2xl font-black text-slate-950">{{ $activeSection['label'] }}</h2>
                        </div>
                        @if (in_array($currentSectionKey, ['datos-generales', 'informacion-personal', 'domicilio'], true) && ($actions['update'] || $actions['create']))
                            <button
                                type="button"
                                wire:click="editInformation"
                                class="rounded-xl bg-red-900 px-5 py-3 text-sm font-bold text-white shadow-md shadow-red-900/15 transition hover:bg-red-800"
                            >
                                {{ $actions['create'] ? 'Registrar información' : 'Editar información' }}
                            </button>
                        @elseif (in_array($currentSectionKey, ['contactos-emergencia', 'escolaridad', 'dependientes-familiares'], true) && $actions['create'])
                            <button
                                type="button"
                                wire:click="createRelatedRecord"
                                class="rounded-xl bg-red-900 px-5 py-3 text-sm font-bold text-white shadow-md shadow-red-900/15 transition hover:bg-red-800"
                            >
                                Agregar registro
                            </button>
                        @endif
                    </div>

                    <div class="p-6 sm:p-8">
                        @if ($currentSectionKey === 'incapacidades' && $incapacityStatistics !== null)
                            <section class="mb-6 rounded-2xl border border-red-100 bg-red-50/60 p-5 shadow-sm">
                                <p class="text-xs font-bold uppercase tracking-[0.18em] text-red-800">Resumen de los últimos 12 meses</p>
                                <dl class="mt-4 grid gap-4 sm:grid-cols-3">
                                    <div><dt class="text-xs font-semibold text-slate-500">Incapacidades</dt><dd class="mt-1 text-2xl font-black text-slate-950">{{ number_format($incapacityStatistics['incapacidades']) }}</dd></div>
                                    <div><dt class="text-xs font-semibold text-slate-500">Días acumulados</dt><dd class="mt-1 text-2xl font-black text-slate-950">{{ number_format($incapacityStatistics['dias']) }}</dd></div>
                                    <div><dt class="text-xs font-semibold text-slate-500">Trabajadores afectados</dt><dd class="mt-1 text-2xl font-black text-slate-950">{{ number_format($incapacityStatistics['trabajadores']) }}</dd></div>
                                </dl>
                            </section>
                        @endif

                        @if ($currentSectionKey === 'epp-asignado')
                            @if ($canViewEppSizeProfile)
                                <section aria-labelledby="epp-size-profile-heading" class="rounded-2xl border border-red-100 bg-gradient-to-br from-red-50/80 to-white p-5 shadow-sm sm:p-6">
                                    <div class="mb-5">
                                        <p class="text-xs font-bold uppercase tracking-[0.18em] text-red-800">Perfil del trabajador</p>
                                        <h3 id="epp-size-profile-heading" class="mt-1 text-lg font-black text-slate-950">Perfil de tallas EPP</h3>
                                    </div>
                                    @if ($sizeProfile)
                                        @can('update', $sizeProfile)
                                            <button
                                                type="button"
                                                wire:click="editSizeProfile"
                                                class="mb-4 rounded-lg bg-red-900 px-4 py-2 text-sm font-bold text-white hover:bg-red-800"
                                            >
                                                Editar tallas
                                            </button>
                                        @endcan
                                        <dl class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                                            @foreach ([
                                                'Calzado' => 'talla_zapatos',
                                                'Overol' => 'talla_overol',
                                                'Camisa' => 'talla_camisa',
                                                'Pantalón' => 'talla_pantalon',
                                                'Chaleco' => 'talla_chaleco',
                                                'Guantes' => 'talla_guantes',
                                            ] as $label => $field)
                                                <div class="rounded-xl border border-slate-100 bg-white px-4 py-3">
                                                    <dt class="text-[11px] font-bold uppercase tracking-wide text-slate-500">{{ $label }}</dt>
                                                    <dd class="mt-1 text-lg font-black text-red-950">{{ $this->formatValue($sizeProfile->{$field}) }}</dd>
                                                </div>
                                            @endforeach
                                        </dl>
                                    @else
                                        <p class="rounded-xl border border-dashed border-slate-300 bg-white/80 px-4 py-5 text-center text-sm font-semibold text-slate-600">
                                            No hay tallas registradas para este trabajador.
                                        </p>
                                    @endif
                                </section>
                            @endif
                            <h3 class="mt-8 text-lg font-black text-slate-950">Historial de EPP asignado</h3>
                        @endif

                        @if ($editingRelatedSection === $currentSectionKey)
                            <form wire:submit="saveRelatedRecord" class="mb-6 space-y-5 rounded-2xl border border-red-100 bg-red-50/40 p-5">
                                <h3 class="text-lg font-black text-slate-950">
                                    {{ $editingRelatedRecordId === null ? 'Registrar ' : 'Editar ' }}{{ $activeSection['label'] }}
                                </h3>
                                @if (in_array($currentSectionKey, ['contactos-emergencia', 'dependientes-familiares'], true))
                                    <label class="block">
                                        <span class="text-sm font-semibold text-slate-700">Parentesco</span>
                                        <select wire:model="relatedForm.parentesco_id" class="form-input mt-2 w-full">
                                            <option value="">Selecciona...</option>
                                            @foreach ($parentescos as $parentesco)
                                                <option value="{{ $parentesco->id }}">{{ $parentesco->nombre }}</option>
                                            @endforeach
                                        </select>
                                        @error('relatedForm.parentesco_id')<span class="field-error">{{ $message }}</span>@enderror
                                    </label>
                                @endif

                                @if ($currentSectionKey === 'contactos-emergencia')
                                    <div class="grid gap-4 sm:grid-cols-2">
                                        <label>
                                            <span class="text-sm font-semibold text-slate-700">Nombre</span>
                                            <input wire:model="relatedForm.emergencia_c" maxlength="50" class="form-input mt-2 w-full">
                                            @error('relatedForm.emergencia_c')<span class="field-error">{{ $message }}</span>@enderror
                                        </label>
                                        <label>
                                            <span class="text-sm font-semibold text-slate-700">Teléfono</span>
                                            <input wire:model="relatedForm.telefono_emergencia" maxlength="50" class="form-input mt-2 w-full">
                                            @error('relatedForm.telefono_emergencia')<span class="field-error">{{ $message }}</span>@enderror
                                        </label>
                                    </div>
                                @elseif ($currentSectionKey === 'escolaridad')
                                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                        @foreach ([
                                            'escolaridad' => ['Escolaridad', 100],
                                            'profesion' => ['Profesión', 100],
                                            'doc_profecion' => ['Documento de profesión', 100],
                                            'matricula_cp' => ['Matrícula / cédula', 8],
                                            'estudia_algo' => ['Qué estudia', 50],
                                            'becas_escolares' => ['Becas escolares', 100],
                                            'grado_escolar' => ['Grado escolar', 100],
                                        ] as $field => [$label, $max])
                                            <label>
                                                <span class="text-sm font-semibold text-slate-700">{{ $label }}</span>
                                                <input wire:model="relatedForm.{{ $field }}" maxlength="{{ $max }}" class="form-input mt-2 w-full">
                                                @error('relatedForm.'.$field)<span class="field-error">{{ $message }}</span>@enderror
                                            </label>
                                        @endforeach
                                        <label>
                                            <span class="text-sm font-semibold text-slate-700">Estudia actualmente</span>
                                            <select wire:model="relatedForm.estudia" class="form-input mt-2 w-full">
                                                <option value="">Selecciona...</option>
                                                <option value="si">Sí</option>
                                                <option value="no">No</option>
                                            </select>
                                            @error('relatedForm.estudia')<span class="field-error">{{ $message }}</span>@enderror
                                        </label>
                                    </div>
                                @else
                                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                        @foreach ([
                                            'nombre' => ['Nombre', 100],
                                            'apellido_paterno' => ['Apellido paterno', 100],
                                            'apellido_materno' => ['Apellido materno', 100],
                                            'curp' => ['CURP', 18],
                                        ] as $field => [$label, $max])
                                            <label>
                                                <span class="text-sm font-semibold text-slate-700">{{ $label }}</span>
                                                <input wire:model="relatedForm.{{ $field }}" maxlength="{{ $max }}" class="form-input mt-2 w-full">
                                                @error('relatedForm.'.$field)<span class="field-error">{{ $message }}</span>@enderror
                                            </label>
                                        @endforeach
                                        <label>
                                            <span class="text-sm font-semibold text-slate-700">Sexo</span>
                                            <select wire:model="relatedForm.sexo" class="form-input mt-2 w-full">
                                                <option value="">Selecciona...</option>
                                                <option value="hombre">Hombre</option>
                                                <option value="mujer">Mujer</option>
                                            </select>
                                            @error('relatedForm.sexo')<span class="field-error">{{ $message }}</span>@enderror
                                        </label>
                                        <label class="flex items-center gap-3 self-end rounded-xl border border-slate-200 bg-white px-4 py-3">
                                            <input type="checkbox" wire:model="relatedForm.es_beneficiario" class="rounded border-slate-300 text-red-900 focus:ring-red-800">
                                            <span class="text-sm font-semibold text-slate-700">Beneficiario</span>
                                        </label>
                                    </div>
                                @endif

                                <div class="flex justify-end gap-3">
                                    <button type="button" wire:click="cancelRelatedEdit" class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700">Cancelar</button>
                                    <button type="submit" class="rounded-xl bg-red-900 px-5 py-2 text-sm font-bold text-white hover:bg-red-800">Guardar</button>
                                </div>
                            </form>
                        @endif

                        @if ($currentSectionKey === 'datos-generales')
                            <dl class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                                @foreach ($details as $label => $value)
                                    <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-5 shadow-sm">
                                        <dt class="text-xs font-bold uppercase tracking-wide text-slate-400">{{ $label }}</dt>
                                        <dd class="mt-2 break-words text-sm font-semibold text-slate-800">{{ $this->formatValue($value) }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                        @elseif (in_array($currentSectionKey, ['informacion-personal', 'domicilio'], true))
                            @if ($details === [])
                                <p class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-5 py-10 text-center text-sm font-semibold text-slate-500">
                                    No hay información registrada.
                                </p>
                            @else
                                <dl class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                                    @foreach ($details as $label => $value)
                                        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                                            <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">{{ $label }}</dt>
                                            <dd class="mt-2 break-words text-sm font-semibold text-slate-900">{{ $this->formatValue($value) }}</dd>
                                        </div>
                                    @endforeach
                                </dl>
                            @endif
                        @elseif (in_array($currentSectionKey, ['contactos-emergencia', 'escolaridad', 'dependientes-familiares'], true))
                            @if ($records->isEmpty())
                                <p class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-5 py-10 text-center text-sm font-semibold text-slate-500">
                                    No hay información registrada.
                                </p>
                            @else
                                <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                                    @foreach ($records as $record)
                                        <article wire:key="record-card-{{ $currentSectionKey }}-{{ $record->id }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                                            <dl class="grid gap-3">
                                                @foreach ($recordColumns as $label => $field)
                                                    <div class="rounded-xl bg-slate-50 p-3">
                                                        <dt class="text-[11px] font-bold uppercase tracking-wide text-slate-500">{{ $label }}</dt>
                                                        <dd class="mt-1.5 break-words text-sm font-semibold text-slate-900">{{ $this->formatValue(data_get($record, $field)) }}</dd>
                                                    </div>
                                                @endforeach
                                            </dl>
                                            @can('update', $record)
                                                <button
                                                    type="button"
                                                    wire:click="editRelatedRecord({{ $record->id }})"
                                                    class="mt-4 rounded-lg border border-red-200 px-4 py-2 text-sm font-bold text-red-900 transition hover:bg-red-50"
                                                >
                                                    Editar información
                                                </button>
                                            @endcan
                                        </article>
                                    @endforeach
                                </div>
                                <div class="mt-5">{{ $records->links() }}</div>
                            @endif
                        @elseif ($currentSectionKey === 'historial-laboral')
                            <section aria-labelledby="current-employment-heading" class="rounded-3xl border border-red-200 bg-gradient-to-br from-red-50 to-white p-5 shadow-sm sm:p-7">
                                <p class="text-xs font-bold uppercase tracking-[0.18em] text-red-800">Situación laboral actual</p>
                                <h3 id="current-employment-heading" class="mt-1 text-xl font-black text-red-950">Registro laboral más reciente</h3>
                                @if ($currentHistory)
                                    <dl class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                                        @foreach ([
                                            'Gerencia organizacional' => $currentHistory->gerenciaTrabajador?->nombre ?? $currentHistory->gerencia?->nombre,
                                            'Departamento' => $currentHistory->departamento?->nombre,
                                            'Puesto' => $currentHistory->puesto?->nombre,
                                            'Obra' => $currentHistory->obra?->nombre,
                                            'Fecha de inicio' => $currentHistory->fecha_inicio,
                                            ($currentHistory->fecha_fin !== null && ! $currentHistory->activo
                                                ? 'Fecha de baja'
                                                : 'Fecha de fin') => $currentHistory->fecha_fin,
                                            'Estado laboral' => $currentHistory->estado_vigencia,
                                            'Correo laboral' => $currentHistory->correo_laboral,
                                            'Registro patronal' => $currentHistory->registro_patronal,
                                        ] as $label => $value)
                                            <div class="rounded-2xl border border-slate-200 bg-white p-4">
                                                <dt class="text-[11px] font-bold uppercase tracking-wide text-slate-500">{{ $label }}</dt>
                                                <dd class="mt-2 text-sm font-semibold text-slate-900">
                                                    @if ($label === 'Estado laboral')
                                                        @php
                                                            $statusClasses = match ($value) {
                                                                'Activo' => 'bg-emerald-100 text-emerald-800',
                                                                'Próximo' => 'bg-amber-100 text-amber-900',
                                                                'Vencido' => 'bg-red-100 text-red-900',
                                                                'Inactivo' => 'bg-slate-200 text-slate-700',
                                                                default => 'bg-slate-100 text-slate-700',
                                                            };
                                                        @endphp
                                                        <span class="inline-flex rounded-full px-3 py-1 text-xs font-bold {{ $statusClasses }}">{{ $value }}</span>
                                                    @else
                                                        {{ $this->formatValue($value) }}
                                                    @endif
                                                </dd>
                                            </div>
                                        @endforeach
                                        @can('view', $currentHistory)
                                            <div class="rounded-2xl border border-slate-200 bg-white p-4">
                                                <dt class="text-[11px] font-bold uppercase tracking-wide text-slate-500">Salario base</dt>
                                                <dd class="mt-2 text-sm font-semibold text-slate-900">{{ $this->formatValue($currentHistory->salario_base) }}</dd>
                                            </div>
                                            <div class="rounded-2xl border border-slate-200 bg-white p-4">
                                                <dt class="text-[11px] font-bold uppercase tracking-wide text-slate-500">Salario diario</dt>
                                                <dd class="mt-2 text-sm font-semibold text-slate-900">{{ $this->formatValue($currentHistory->salario_diario) }}</dd>
                                            </div>
                                        @endcan
                                    </dl>
                                @else
                                    <p class="mt-4 rounded-2xl border border-dashed border-red-200 bg-white/80 px-5 py-8 text-center text-sm font-semibold text-slate-600">
                                        No hay información registrada.
                                    </p>
                                @endif
                            </section>

                            <section aria-labelledby="employment-history-heading" class="mt-8">
                                <div class="mb-5">
                                    <p class="text-xs font-bold uppercase tracking-[0.18em] text-slate-500">Movimientos registrados</p>
                                    <h3 id="employment-history-heading" class="mt-1 text-xl font-black text-slate-950">Historial de movimientos laborales</h3>
                                </div>
                                @if ($records->isEmpty())
                                    <p class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-5 py-10 text-center text-sm font-semibold text-slate-500">
                                        No hay información registrada.
                                    </p>
                                @else
                                    <ol class="relative space-y-5 border-l-2 border-red-100 pl-5 sm:pl-7">
                                        @foreach ($records as $movement)
                                            <li wire:key="history-movement-{{ $movement->id }}" class="relative">
                                                @php
                                                    $isCurrentMovement = $currentHistory?->id === $movement->id && $movement->estaVigente();
                                                    $movementLabel = $isCurrentMovement
                                                        ? 'Movimiento actual'
                                                        : ($movement->fecha_inicio?->gt(today()) ? 'Próximo movimiento' : 'Movimiento anterior');
                                                @endphp
                                                <span class="absolute -left-[1.65rem] top-5 h-3 w-3 rounded-full border-2 border-white {{ $isCurrentMovement ? 'bg-red-900 ring-4 ring-red-100' : 'bg-slate-400' }} sm:-left-[2.15rem]"></span>
                                                <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                                                    <div class="flex flex-col gap-2 border-b border-slate-100 pb-4 sm:flex-row sm:items-start sm:justify-between">
                                                        <div>
                                                            <p class="text-[11px] font-black uppercase tracking-[0.16em] {{ $isCurrentMovement ? 'text-red-800' : 'text-slate-500' }}">
                                                                {{ $movementLabel }}
                                                            </p>
                                                            <h4 class="mt-1 text-base font-black text-slate-950">
                                                                {{ $this->formatValue($movement->fecha_inicio) }}
                                                                <span class="font-medium text-slate-500">
                                                                    {{ $movement->fecha_fin !== null && ! $movement->activo ? '— Baja: ' : '— ' }}{{ $this->formatValue($movement->fecha_fin) }}
                                                                </span>
                                                            </h4>
                                                        </div>
                                                        <span class="inline-flex w-fit rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-700">{{ $movement->estado_vigencia }}</span>
                                                    </div>
                                                    <dl class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                                                        @foreach ([
                                                            'Gerencia' => $movement->gerenciaTrabajador?->nombre ?? $movement->gerencia?->nombre,
                                                            'Departamento' => $movement->departamento?->nombre,
                                                            'Puesto' => $movement->puesto?->nombre,
                                                            'Obra' => $movement->obra?->nombre,
                                                            'Correo laboral' => $movement->correo_laboral,
                                                            'Registro patronal' => $movement->registro_patronal,
                                                        ] as $label => $value)
                                                            <div class="rounded-xl bg-slate-50 p-3">
                                                                <dt class="text-[11px] font-bold uppercase tracking-wide text-slate-500">{{ $label }}</dt>
                                                                <dd class="mt-1.5 break-words text-sm font-semibold text-slate-900">{{ $this->formatValue($value) }}</dd>
                                                            </div>
                                                        @endforeach
                                                        @can('view', $movement)
                                                            <div class="rounded-xl bg-slate-50 p-3">
                                                                <dt class="text-[11px] font-bold uppercase tracking-wide text-slate-500">Salario base</dt>
                                                                <dd class="mt-1.5 text-sm font-semibold text-slate-900">{{ $this->formatValue($movement->salario_base) }}</dd>
                                                            </div>
                                                            <div class="rounded-xl bg-slate-50 p-3">
                                                                <dt class="text-[11px] font-bold uppercase tracking-wide text-slate-500">Salario diario</dt>
                                                                <dd class="mt-1.5 text-sm font-semibold text-slate-900">{{ $this->formatValue($movement->salario_diario) }}</dd>
                                                            </div>
                                                        @endcan
                                                    </dl>
                                                </article>
                                            </li>
                                        @endforeach
                                    </ol>
                                @endif
                            </section>
                        @elseif ($currentSectionKey === 'movimientos-afiliatorios' && auth()->user()->gerencia?->nombre === 'Nóminas')
                            @if ($records->isEmpty())
                                <p class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-5 py-10 text-center text-sm font-semibold text-slate-500">
                                    No hay movimientos afiliatorios registrados
                                </p>
                            @else
                                <div class="space-y-4">
                                    @foreach ($records as $movement)
                                        @php
                                            $badgeClasses = match ($movement->tipo) {
                                                'Alta' => 'bg-emerald-100 text-emerald-800',
                                                'Baja' => 'bg-rose-100 text-rose-800',
                                                default => 'bg-slate-200 text-slate-700',
                                            };
                                        @endphp
                                        <article wire:key="payroll-worker-movement-{{ $movement->id }}" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                                            <header class="flex flex-col gap-3 border-b border-slate-100 bg-slate-50 p-4 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                                            <h3 class="text-lg font-black text-red-950">Movimiento afiliatorio: {{ $movement->tipo }}</h3>
                                                <span class="inline-flex w-fit rounded-full px-3 py-1 text-xs font-black {{ $badgeClasses }}">
                                                    {{ $movement->tipo }}
                                                </span>
                                            </header>
                                            <dl class="grid gap-4 p-4 lg:grid-cols-2 sm:p-5">
                                                <div>
                                                    <dt class="text-xs font-black uppercase tracking-wider text-slate-400">NT del trabajador</dt>
                                                    <dd class="mt-1.5 break-words text-sm font-semibold text-slate-900">{{ $trabajador->nt }}</dd>
                                                </div>
                                                <div>
                                                    <dt class="text-xs font-black uppercase tracking-wider text-slate-400">Nombre completo</dt>
                                                    <dd class="mt-1.5 break-words text-sm font-semibold text-slate-900">{{ trim($trabajador->nombre.' '.$trabajador->apellido_paterno.' '.$trabajador->apellido_materno) }}</dd>
                                                </div>
                                                <div>
                                                    <dt class="text-xs font-black uppercase tracking-wider text-slate-400">Empresa</dt>
                                                    <dd class="mt-1.5 break-words text-sm font-semibold text-slate-900">{{ $movement->empresa?->razon_social ?? '—' }}</dd>
                                                </div>
                                                <div>
                                                    <dt class="text-xs font-black uppercase tracking-wider text-slate-400">Registro patronal</dt>
                                                    <dd class="mt-1.5 break-words text-sm font-semibold text-slate-900">{{ $movement->registro_patronal ?: '—' }}</dd>
                                                </div>
                                                <div>
                                                    <dt class="text-xs font-black uppercase tracking-wider text-slate-400">Fecha del movimiento</dt>
                                                    <dd class="mt-1.5 break-words text-sm font-semibold text-slate-900">{{ $movement->fecha_movimiento?->format('d/m/Y') ?? '—' }}</dd>
                                                </div>
                                            </dl>
                                        </article>
                                    @endforeach
                                </div>
                                <div class="mt-5">{{ $records->links() }}</div>
                            @endif
                        @elseif ($currentSectionKey === 'contratos' && auth()->user()->gerencia?->nombre === 'Nóminas')
                            @if ($records->isEmpty())
                                <p class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-5 py-10 text-center text-sm font-semibold text-slate-500">
                                    No hay contratos registrados
                                </p>
                            @else
                                <div class="grid gap-4 sm:grid-cols-2">
                                    @foreach ($records as $record)
                                        <article wire:key="payroll-worker-contract-{{ $record->id }}" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                                            <div class="h-1.5 bg-red-900"></div>
                                            <dl class="grid gap-4 p-5">
                                                <div>
                                                    <dt class="text-xs font-black uppercase tracking-wider text-slate-500">Tipo de contrato</dt>
                                                    <dd class="mt-1.5 break-words text-sm font-semibold text-slate-900">{{ $record->tipo }}</dd>
                                                </div>
                                                <div>
                                                    <dt class="text-xs font-black uppercase tracking-wider text-slate-500">Fecha de registro</dt>
                                                    <dd class="mt-1.5 text-sm font-semibold text-slate-900">{{ $record->fecha_registro?->format('d/m/Y') ?? '—' }}</dd>
                                                </div>
                                                <div>
                                                    <dt class="text-xs font-black uppercase tracking-wider text-slate-500">Documento</dt>
                                                    @if (filled($record->documento_path))
                                                        <dd class="mt-1.5 text-sm font-semibold text-slate-900">Disponible</dd>
                                                        @can('view', $record)
                                                            @can('view', $trabajador)
                                                                <a href="{{ route('contratos.documento', $record) }}" class="mt-3 inline-flex rounded-lg bg-red-900 px-4 py-2 text-sm font-bold text-white transition hover:bg-red-800">
                                                                    Descargar PDF
                                                                </a>
                                                            @endcan
                                                        @endcan
                                                    @else
                                                        <dd class="mt-1.5 text-sm font-semibold text-slate-500">Sin documento adjunto</dd>
                                                    @endif
                                                </div>
                                            </dl>
                                        </article>
                                    @endforeach
                                </div>
                            @endif
                        @elseif ($records->isEmpty())
                            <p class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-5 py-10 text-center text-sm font-semibold text-slate-500">
                                No hay información registrada.
                            </p>
                        @else
                            <div class="overflow-x-auto">
                                <table class="w-full text-left text-sm">
                                    <thead class="bg-slate-50 text-xs font-bold uppercase tracking-wide text-slate-500">
                                        <tr>
                                            @foreach ($recordColumns as $label => $field)
                                                <th scope="col" class="whitespace-nowrap px-4 py-3">{{ $label }}</th>
                                            @endforeach
                                            @if (in_array($currentSectionKey, ['evaluaciones-clinicas', 'evaluaciones-psicologicas'], true))
                                                <th scope="col" class="whitespace-nowrap px-4 py-3">Detalle</th>
                                                <th scope="col" class="whitespace-nowrap px-4 py-3">Edición</th>
                                            @elseif ($canEditRecords)
                                                <th scope="col" class="whitespace-nowrap px-4 py-3">Acciones</th>
                                            @endif
                                            @if (in_array($currentSectionKey, ['contactos-emergencia', 'dependientes-familiares'], true))
                                                <th scope="col" class="whitespace-nowrap px-4 py-3">Acciones</th>
                                            @endif
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @foreach ($records as $record)
                                            <tr wire:key="record-{{ $currentSectionKey }}-{{ $record->id }}" class="hover:bg-red-50/30">
                                                @foreach ($recordColumns as $field)
                                                    <td class="whitespace-nowrap px-4 py-3 text-slate-700">
                                                        @if (
                                                            (in_array($currentSectionKey, ['historial-laboral', 'vacaciones'], true) && $field === 'estado_vigencia')
                                                            || ($currentSectionKey === 'incapacidades' && $field === 'estado_calculado')
                                                            || ($currentSectionKey === 'cursos' && $field === 'estado_vigencia')
                                                        )
                                                            @php
                                                                $recordState = $currentSectionKey === 'incapacidades'
                                                                    ? $record->estado_calculado
                                                                    : $record->estado_vigencia;
                                                                $statusClasses = match ($recordState) {
                                                                    'Activo' => 'bg-emerald-50 text-emerald-700',
                                                                    'Vigente' => 'bg-emerald-50 text-emerald-700',
                                                                    'Próximo' => 'bg-amber-50 text-amber-800',
                                                                    'Próxima' => 'bg-amber-50 text-amber-800',
                                                                    'En curso' => 'bg-emerald-50 text-emerald-700',
                                                                    'Finalizada' => 'bg-slate-100 text-slate-600',
                                                                    'Vencido' => 'bg-red-50 text-red-800',
                                                                    'Vencida' => 'bg-red-50 text-red-800',
                                                                    'Sin vigencia definida' => 'bg-slate-100 text-slate-600',
                                                                    'Inactivo' => 'bg-slate-100 text-slate-600',
                                                                    default => 'bg-slate-100 text-slate-500',
                                                                };
                                                            @endphp
                                                            <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-bold {{ $statusClasses }}">{{ $recordState }}</span>
                                                        @elseif ($currentSectionKey === 'cursos' && $field === 'constancia_path')
                                                            @if (filled($record->constancia_path) && auth()->user()->can('view', $record))
                                                                <a href="{{ route('cursos.constancia', $record) }}" target="_blank" rel="noopener" class="font-bold text-red-800 underline hover:text-red-950">Ver constancia</a>
                                                            @else
                                                                —
                                                            @endif
                                                        @else
                                                            {{ $this->formatValue(data_get($record, $field)) }}
                                                        @endif
                                                    </td>
                                                @endforeach
                                                @if ($currentSectionKey === 'evaluaciones-clinicas')
                                                    <td class="whitespace-nowrap px-4 py-3">
                                                        <button
                                                            type="button"
                                                            wire:click="openClinicalEvaluation({{ $record->id }})"
                                                            class="font-bold text-red-800 hover:text-red-950"
                                                        >
                                                            Ver evaluación
                                                        </button>
                                                    </td>
                                                @elseif ($currentSectionKey === 'evaluaciones-psicologicas')
                                                    <td class="whitespace-nowrap px-4 py-3">
                                                        <button
                                                            type="button"
                                                            wire:click="openPsychologicalEvaluation({{ $record->id }})"
                                                            class="font-bold text-red-800 hover:text-red-950"
                                                        >
                                                            Ver evaluación completa
                                                        </button>
                                                    </td>
                                                @endif
                                                @if ($canEditRecords && ! in_array($currentSectionKey, ['evaluaciones-clinicas', 'evaluaciones-psicologicas'], true))
                                                    <td class="whitespace-nowrap px-4 py-3">
                                                        @if ($currentSectionKey !== 'equipo-asignado' || $record->fecha_baja === null)
                                                            @can('update', $record)
                                                                <button
                                                                    type="button"
                                                                    wire:click="editRecord({{ $record->id }})"
                                                                    class="font-bold text-red-800 hover:text-red-950"
                                                                >
                                                                    Editar
                                                                </button>
                                                            @endcan
                                                        @endif
                                                    </td>
                                                @endif
                                                @if ($canEditRecords && in_array($currentSectionKey, ['evaluaciones-clinicas', 'evaluaciones-psicologicas'], true))
                                                    <td class="whitespace-nowrap px-4 py-3">
                                                        @can('update', $record)
                                                            <button
                                                                type="button"
                                                                wire:click="editRecord({{ $record->id }})"
                                                                class="font-bold text-red-800 hover:text-red-950"
                                                            >
                                                                Editar
                                                            </button>
                                                        @endcan
                                                    </td>
                                                @endif
                                                @if (in_array($currentSectionKey, ['contactos-emergencia', 'dependientes-familiares'], true))
                                                    <td class="whitespace-nowrap px-4 py-3">
                                                        @can('update', $record)
                                                            <button
                                                                type="button"
                                                                wire:click="editRelatedRecord({{ $record->id }})"
                                                                class="font-bold text-red-800 hover:text-red-950"
                                                            >
                                                                Editar
                                                            </button>
                                                        @endcan
                                                    </td>
                                                @endif
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            <div class="mt-5">{{ $records->links() }}</div>

                            @if ($clinicalEvaluation)
                                <section id="clinical-evaluation-detail" aria-label="Detalle de evaluación clínica" class="mt-8 space-y-6 rounded-2xl border border-red-100 bg-slate-50/70 p-5 sm:p-7">
                                    <div class="flex flex-col gap-4 border-b border-slate-200 pb-5 sm:flex-row sm:items-start sm:justify-between">
                                        <div>
                                            <p class="text-xs font-bold uppercase tracking-[0.18em] text-red-800">Evaluación clínica #{{ $clinicalEvaluation->id }}</p>
                                            <h3 class="mt-1 text-xl font-black text-slate-950">
                                                {{ $clinicalEvaluation->fecha_evaluacion?->format('d/m/Y') ?? '—' }}
                                            </h3>
                                            <p class="mt-1 text-sm font-semibold text-slate-600">{{ $clinicalEvaluation->tipo_examen ?: '—' }}</p>
                                        </div>
                                        <button
                                            type="button"
                                            wire:click="closeClinicalEvaluation"
                                            class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-100"
                                        >
                                            Cerrar detalle
                                        </button>
                                    </div>

                                    <div class="grid gap-5 xl:grid-cols-2">
                                        @foreach ($clinicalEvaluationGroups as $groupLabel => $fields)
                                            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                                                <h4 class="text-sm font-black text-red-950">{{ $groupLabel }}</h4>
                                                @if (collect($fields)->every(fn ($value) => $value === null || $value === ''))
                                                    <p class="mt-3 text-sm text-slate-500">Sin información registrada.</p>
                                                @else
                                                    <dl class="mt-4 grid gap-3 sm:grid-cols-2">
                                                        @foreach ($fields as $label => $value)
                                                            <div class="rounded-xl bg-slate-50 p-3">
                                                                <dt class="text-xs font-bold uppercase tracking-wide text-slate-400">{{ $label }}</dt>
                                                                <dd class="mt-1.5 whitespace-pre-line break-words text-sm font-semibold text-slate-800">{{ $this->formatValue($value) }}</dd>
                                                            </div>
                                                        @endforeach
                                                    </dl>
                                                @endif
                                            </section>
                                        @endforeach
                                    </div>
                                </section>
                            @endif

                            @if ($psychologicalEvaluation)
                                <section id="psychological-evaluation-detail" aria-label="Detalle de evaluación psicológica" class="mt-8 space-y-6 rounded-2xl border border-red-100 bg-slate-50/70 p-5 sm:p-7">
                                    <div class="flex flex-col gap-4 border-b border-slate-200 pb-5 sm:flex-row sm:items-start sm:justify-between">
                                        <div>
                                            <p class="text-xs font-bold uppercase tracking-[0.18em] text-red-800">
                                                Detalle de evaluación psicológica #{{ $psychologicalEvaluation->id }}
                                            </p>
                                            <h3 class="mt-1 text-xl font-black text-slate-950">
                                                {{ $psychologicalEvaluation->fecha_eval?->format('d/m/Y') ?? '—' }}
                                            </h3>
                                        </div>
                                        <button
                                            type="button"
                                            wire:click="closePsychologicalEvaluation"
                                            class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-100"
                                        >
                                            Cerrar detalle
                                        </button>
                                    </div>

                                    <div class="grid gap-5 xl:grid-cols-2">
                                        @foreach ($psychologicalEvaluationGroups as $groupLabel => $fields)
                                            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                                                <h4 class="text-sm font-black text-red-950">{{ $groupLabel }}</h4>
                                                <dl class="mt-4 grid gap-3 sm:grid-cols-2">
                                                    @foreach ($fields as $label => $value)
                                                        <div class="rounded-xl bg-slate-50 p-3">
                                                            <dt class="text-xs font-bold uppercase tracking-wide text-slate-400">{{ $label }}</dt>
                                                            <dd class="mt-1.5 whitespace-pre-line break-words text-sm font-semibold text-slate-800">{{ $this->formatValue($value) }}</dd>
                                                        </div>
                                                    @endforeach
                                                </dl>
                                            </section>
                                        @endforeach
                                    </div>
                                </section>
                            @endif
                        @endif
                    </div>
                </section>
            </div>
        @endif
    </div>
</div>
