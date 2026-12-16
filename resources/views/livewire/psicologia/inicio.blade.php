<div class="relative min-h-screen overflow-hidden bg-slate-50">

    {{-- Fondo geométrico --}}
    <div
        aria-hidden="true"
        class="pointer-events-none absolute inset-0 overflow-hidden"
    >
        <div class="absolute -right-56 -top-72 h-[560px] w-[560px] rotate-45 bg-red-950"></div>
        <div class="absolute -right-32 -top-64 h-[520px] w-[520px] rotate-45 border-2 border-red-700/20"></div>
        <div class="absolute right-16 top-28 h-px w-96 -rotate-[35deg] bg-red-700/20"></div>
        <div class="absolute -bottom-80 -left-64 h-[560px] w-[560px] rotate-45 bg-red-950/95"></div>
        <div class="absolute -bottom-44 -left-24 h-[440px] w-[440px] rotate-45 border border-red-700/20"></div>
    </div>

    <div class="relative flex min-h-screen flex-col md:flex-row">

        {{-- Sidebar --}}
        <aside class="flex w-full shrink-0 flex-col border-r border-slate-200/80 bg-white/95 shadow-xl shadow-slate-900/5 backdrop-blur-xl md:w-72">

            <div class="border-b border-slate-100 px-7 py-8">

                <div class="flex items-center gap-4">
                    <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-red-900 text-xl font-black text-white shadow-lg shadow-red-900/20">
                        GC
                    </div>

                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.22em] text-red-800">
                            Grupo CAVI
                        </p>

                        <p class="mt-1 text-sm font-semibold text-slate-900">
                            Capital Humano
                        </p>
                    </div>
                </div>

                <div class="mt-8">
                    <p class="text-xs font-semibold uppercase tracking-[0.25em] text-slate-400">
                        Gerencia
                    </p>

                    <h2 class="mt-1 text-2xl font-black tracking-tight text-slate-950">
                        Psicología
                    </h2>

                    <div class="mt-3 h-1 w-12 rounded-full bg-red-800"></div>
                </div>

            </div>

            <nav class="flex-1 space-y-1.5 px-4 py-6">

                <button
                    type="button"
                    wire:click="openSection('inicio')"
                    class="{{ $section === 'inicio'
                        ? 'flex w-full items-center gap-3 rounded-xl bg-red-900 px-4 py-3 text-left text-sm font-semibold text-white shadow-md shadow-red-900/15'
                        : 'flex w-full items-center gap-3 rounded-xl px-4 py-3 text-left text-sm font-medium text-slate-600 transition hover:bg-red-50 hover:text-red-900' }}"
                >
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg {{ $section === 'inicio' ? 'bg-white/10' : 'bg-slate-100' }}">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="1.8"
                                d="M3 11.5 12 4l9 7.5M5 10v10h14V10M9 20v-6h6v6"
                            />
                        </svg>
                    </span>

                    Inicio
                </button>

                @can('viewAny', App\Models\Psicologia::class)
                    <button
                        type="button"
                        wire:click="openSection('expedientes')"
                        class="{{ in_array($section, ['expedientes', 'evaluacion-trabajador'], true)
                            ? 'flex w-full items-center gap-3 rounded-xl bg-red-900 px-4 py-3 text-left text-sm font-semibold text-white shadow-md shadow-red-900/15'
                            : 'flex w-full items-center gap-3 rounded-xl px-4 py-3 text-left text-sm font-medium text-slate-600 transition hover:bg-red-50 hover:text-red-900' }}"
                    >
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg {{ in_array($section, ['expedientes', 'evaluacion-trabajador'], true) ? 'bg-white/10' : 'bg-slate-100' }}">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="1.8"
                                    d="M8 4h8m-7 4h6m-8 4h10m-10 4h7M6 2h12a2 2 0 012 2v16H4V4a2 2 0 012-2Z"
                                />
                            </svg>
                        </span>

                        Expedientes
                    </button>
                @endcan

                @if (auth()->user()->canManagePermissions())
                    <a href="{{ route('admin.usuarios') }}"
                        class="flex w-full items-center gap-3 rounded-xl px-4 py-3 text-left text-sm font-medium text-slate-600 transition hover:bg-red-50 hover:text-red-900">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-red-50 text-red-800">A</span>
                        Administración
                    </a>
                @endif

                @can('viewAny', \App\Models\Psicologia::class)
                    <button
                        type="button"
                        wire:click="openSection('reportes')"
                        class="{{ $section === 'reportes'
                            ? 'flex w-full items-center gap-3 rounded-xl bg-red-900 px-4 py-3 text-left text-sm font-semibold text-white shadow-md shadow-red-900/15'
                            : 'flex w-full items-center gap-3 rounded-xl px-4 py-3 text-left text-sm font-medium text-slate-600 transition hover:bg-red-50 hover:text-red-900' }}"
                    >
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg {{ $section === 'reportes' ? 'bg-white/10' : 'bg-slate-100' }}">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-width="1.8" d="M4 19V9m5 10V5m5 14v-7m5 7V3" />
                            </svg>
                        </span>
                        Reportes
                    </button>
                @endcan

                @can('viewAny', \App\Models\Sancion::class)
                    <button
                        type="button"
                        wire:click="openSection('sanciones')"
                        class="{{ $section === 'sanciones'
                            ? 'flex w-full items-center gap-3 rounded-xl bg-red-900 px-4 py-3 text-left text-sm font-semibold text-white shadow-md shadow-red-900/15'
                            : 'flex w-full items-center gap-3 rounded-xl px-4 py-3 text-left text-sm font-medium text-slate-600 transition hover:bg-red-50 hover:text-red-900' }}"
                    >
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg {{ $section === 'sanciones' ? 'bg-white/10' : 'bg-slate-100' }}">
                            <span class="text-lg font-black">S</span>
                        </span>
                        Sanciones
                    </button>
                @endcan

                @can('viewAny', \App\Models\CursoCatalogo::class)
                    <button
                        type="button"
                        wire:click="openSection('catalogo-cursos')"
                        class="{{ $section === 'catalogo-cursos'
                            ? 'flex w-full items-center gap-3 rounded-xl bg-red-900 px-4 py-3 text-left text-sm font-semibold text-white shadow-md shadow-red-900/15'
                            : 'flex w-full items-center gap-3 rounded-xl px-4 py-3 text-left text-sm font-medium text-slate-600 transition hover:bg-red-50 hover:text-red-900' }}"
                    >
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg {{ $section === 'catalogo-cursos' ? 'bg-white/10' : 'bg-slate-100' }}">
                            <span class="text-lg font-black">C</span>
                        </span>
                        Cursos y capacitaciones
                    </button>
                @endcan

                @can('viewAny', \App\Models\Curso::class)
                    <button
                        type="button"
                        wire:click="openSection('cursos-realizados')"
                        class="{{ $section === 'cursos-realizados'
                            ? 'flex w-full items-center gap-3 rounded-xl bg-red-900 px-4 py-3 text-left text-sm font-semibold text-white shadow-md shadow-red-900/15'
                            : 'flex w-full items-center gap-3 rounded-xl px-4 py-3 text-left text-sm font-medium text-slate-600 transition hover:bg-red-50 hover:text-red-900' }}"
                    >
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg {{ $section === 'cursos-realizados' ? 'bg-white/10' : 'bg-slate-100' }}">
                            <span class="text-lg font-black">R</span>
                        </span>
                        Cursos realizados por trabajadores
                    </button>
                @endcan

            </nav>

            <div class="border-t border-slate-100 p-4">
                <div class="rounded-2xl bg-slate-50 p-4">

                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-full bg-red-900 font-bold text-white">
                            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                        </div>

                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-slate-900">
                                {{ auth()->user()->name }}
                            </p>

                            <p class="truncate text-xs text-slate-500">
                                Psicología
                            </p>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('logout') }}" class="mt-4">
                        @csrf

                        <button
                            type="submit"
                            class="w-full rounded-lg border border-red-100 bg-red-50 px-3 py-2 text-sm font-semibold text-red-800 hover:bg-red-100"
                        >
                            Cerrar sesión
                        </button>
                    </form>

                </div>
            </div>

        </aside>

        {{-- Contenido --}}
        <section class="relative min-w-0 flex-1">

            <header class="border-b border-slate-200/80 bg-white/80 px-4 py-5 backdrop-blur-xl sm:px-6 lg:px-10">
                <div class="flex items-center justify-between">

                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.23em] text-red-800">
                            Sistema de Información
                        </p>

                        <p class="mt-1 text-sm font-medium text-slate-500">
                            Gestión del Capital Humano
                        </p>
                    </div>

                    <div class="text-right">
                        <p class="text-sm font-semibold text-slate-900">
                            {{ auth()->user()->name }}
                        </p>

                        <p class="text-xs font-medium text-red-800">
                            Gerencia · Psicología
                        </p>
                    </div>

                </div>
            </header>

            <main class="px-4 py-6 sm:px-6 lg:px-10 lg:py-8">

                @if (session()->has('success'))
                    <div class="mb-6 rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm font-semibold text-emerald-800">
                        {{ session('success') }}
                    </div>
                @endif

                @if ($section === 'sanciones')
                    <div class="space-y-6">
                        <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                            <div>
                                <p class="text-xs font-bold uppercase tracking-[0.2em] text-red-800">Psicología</p>
                                <h1 class="mt-2 text-3xl font-black text-slate-950">Sanciones</h1>
                                <p class="mt-2 text-sm text-slate-500">Registro y consulta de sanciones laborales por trabajador.</p>
                            </div>
                            @can('create', \App\Models\Sancion::class)
                                @if (! $sancionFormOpen)
                                    <button type="button" wire:click="createSancion" class="rounded-xl bg-red-900 px-5 py-3 text-sm font-bold text-white shadow-md hover:bg-red-950">Registrar sanción</button>
                                @endif
                            @endcan
                        </header>

                        @if ($sancionFormOpen)
                            <form wire:submit="saveSancion" class="space-y-6 rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                                <h2 class="text-xl font-black text-slate-950">Registrar sanción</h2>
                                <label class="block">
                                    <span class="text-sm font-semibold text-slate-700">Trabajador</span>
                                    <select wire:model="sancionTrabajadorId" class="form-input mt-2 w-full">
                                        <option value="">Selecciona un trabajador</option>
                                        @foreach ($trabajadoresParaSanciones as $worker)
                                            <option value="{{ $worker->id }}">{{ $worker->nt }} · {{ $worker->nombre }} {{ $worker->apellido_paterno }} {{ $worker->apellido_materno }}</option>
                                        @endforeach
                                    </select>
                                    @error('sancionTrabajadorId') <span class="field-error">{{ $message }}</span> @enderror
                                </label>

                                <div class="grid gap-4 sm:grid-cols-2">
                                    <label>
                                        <span class="text-sm font-semibold text-slate-700">Fecha</span>
                                        <input wire:model="sancionFecha" type="date" required class="form-input mt-2 w-full">
                                        @error('sancionFecha') <span class="field-error">{{ $message }}</span> @enderror
                                    </label>
                                    <label>
                                        <span class="text-sm font-semibold text-slate-700">Tipo de sanción</span>
                                        <select wire:model="sancionTipo" required class="form-input mt-2 w-full">
                                            <option value="">Selecciona un tipo</option>
                                            @foreach (\App\Models\Sancion::TIPOS as $tipoSancion)
                                                <option value="{{ $tipoSancion }}">{{ $tipoSancion }}</option>
                                            @endforeach
                                        </select>
                                        @error('sancionTipo') <span class="field-error">{{ $message }}</span> @enderror
                                    </label>
                                </div>

                                <label class="block">
                                    <span class="text-sm font-semibold text-slate-700">Motivo</span>
                                    <textarea wire:model="sancionMotivo" rows="5" required class="form-input mt-2 w-full"></textarea>
                                    @error('sancionMotivo') <span class="field-error">{{ $message }}</span> @enderror
                                </label>

                                <label class="block">
                                    <span class="text-sm font-semibold text-slate-700">Adjunto opcional (PDF, JPG o PNG; máximo 5 MB)</span>
                                    <input wire:model="sancionAdjunto" type="file" accept=".pdf,.jpg,.jpeg,.png" class="form-input mt-2 w-full">
                                    @error('sancionAdjunto') <span class="field-error">{{ $message }}</span> @enderror
                                    <span wire:loading wire:target="sancionAdjunto" class="mt-2 block text-sm text-slate-500">Subiendo documento…</span>
                                </label>

                                <div class="flex flex-wrap justify-end gap-3 border-t border-slate-100 pt-5">
                                    <button type="button" wire:click="cancelSancionForm" class="rounded-xl border border-slate-300 px-5 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancelar</button>
                                    <button type="submit" class="rounded-xl bg-red-900 px-6 py-3 text-sm font-bold text-white hover:bg-red-950">Guardar sanción</button>
                                </div>
                            </form>
                        @endif

                        <section class="space-y-4 rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                                <div>
                                    <h2 class="text-xl font-black text-slate-950">Sanciones registradas</h2>
                                    <p class="mt-1 text-sm text-slate-500">{{ number_format($sanciones->total()) }} registros</p>
                                </div>
                                <input
                                    wire:model.live.debounce.350ms="sancionSearch"
                                    type="search"
                                    placeholder="Buscar por NT, trabajador o tipo"
                                    class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm sm:max-w-md"
                                >
                            </div>

                            <div class="space-y-4">
                                @forelse ($sanciones as $sancion)
                                    <article wire:key="sancion-{{ $sancion->id }}" class="rounded-2xl border border-slate-200 bg-slate-50/70 p-5">
                                        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                                            <div>
                                                <p class="text-xs font-black uppercase tracking-wider text-red-800">{{ $sancion->tipo }}</p>
                                                <h3 class="mt-1 text-lg font-black text-slate-950">
                                                    {{ $sancion->trabajador?->nombre }} {{ $sancion->trabajador?->apellido_paterno }} {{ $sancion->trabajador?->apellido_materno }}
                                                </h3>
                                                <p class="mt-1 text-sm text-slate-600">NT: {{ $sancion->trabajador?->nt ?? '—' }} · Fecha: {{ $sancion->fecha?->format('d/m/Y') }}</p>
                                            </div>
                                        </div>
                                        <p class="mt-4 whitespace-pre-wrap text-sm leading-6 text-slate-700">{{ $sancion->motivo }}</p>
                                        @if (filled($sancion->adjunto) && auth()->user()->can('view', $sancion))
                                            <a href="{{ route('sanciones.adjunto', $sancion) }}" target="_blank" rel="noopener" class="mt-4 inline-flex rounded-lg bg-red-900 px-4 py-2 text-sm font-bold text-white hover:bg-red-950">Ver documento</a>
                                        @else
                                            <p class="mt-4 text-sm text-slate-500">Sin documento adjunto.</p>
                                        @endif
                                    </article>
                                @empty
                                    <div class="rounded-2xl border border-dashed border-slate-300 px-6 py-12 text-center text-sm text-slate-500">No hay sanciones que coincidan con la búsqueda.</div>
                                @endforelse
                            </div>
                            @if ($sanciones->hasPages())
                                <div class="pt-2">{{ $sanciones->links() }}</div>
                            @endif
                        </section>
                    </div>
                @elseif ($section === 'catalogo-cursos')
                    <div class="space-y-6">
                        <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                            <div>
                                <p class="text-xs font-bold uppercase tracking-[0.2em] text-red-800">Catálogo</p>
                                <h1 class="mt-2 text-3xl font-black text-slate-950">Cursos y capacitaciones</h1>
                                <p class="mt-2 text-sm text-slate-500">Administra los cursos disponibles para asignarlos a trabajadores.</p>
                            </div>
                            @can('create', \App\Models\CursoCatalogo::class)
                                @if (! $catalogoCursoFormOpen)
                                    <button
                                        type="button"
                                        wire:click="createCatalogoCurso"
                                        class="rounded-xl bg-red-900 px-5 py-3 text-sm font-bold text-white shadow-md hover:bg-red-950"
                                    >Registrar curso</button>
                                @endif
                            @endcan
                        </header>

                        @if ($catalogoCursoFormOpen)
                            <form wire:submit="saveCatalogoCurso" class="space-y-6 rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                                <h2 class="text-xl font-black text-slate-950">{{ $catalogoCursoId ? 'Editar curso' : 'Nuevo curso' }}</h2>
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <label>
                                        <span class="text-sm font-semibold text-slate-700">Sección</span>
                                        <select wire:model.live="catalogoCursoSeccion" class="form-input mt-2 w-full">
                                            <option value="">Selecciona una sección</option>
                                            @foreach ($seccionesCurso as $sectionOption)
                                                <option value="{{ $sectionOption }}">{{ $sectionOption }}</option>
                                            @endforeach
                                        </select>
                                        @error('catalogoCursoSeccion') <span class="field-error">{{ $message }}</span> @enderror
                                    </label>

                                    @if ($catalogoCursoSeccion === \App\Models\CursoCatalogo::SECCION_CAPACITACION)
                                        <label>
                                            <span class="text-sm font-semibold text-slate-700">Tipo</span>
                                            <select wire:model="catalogoCursoTipo" class="form-input mt-2 w-full">
                                                <option value="">Selecciona un tipo</option>
                                                @foreach ($tiposCurso as $type)
                                                    <option value="{{ $type }}">{{ $type }}</option>
                                                @endforeach
                                            </select>
                                            @error('catalogoCursoTipo') <span class="field-error">{{ $message }}</span> @enderror
                                        </label>
                                    @endif

                                    <label>
                                        <span class="text-sm font-semibold text-slate-700">Nombre del instructor</span>
                                        <input wire:model="catalogoCursoInstructor" type="text" maxlength="255" class="form-input mt-2 w-full">
                                        @error('catalogoCursoInstructor') <span class="field-error">{{ $message }}</span> @enderror
                                    </label>
                                    <label>
                                        <span class="text-sm font-semibold text-slate-700">Curso / capacitación</span>
                                        <input wire:model="catalogoCursoTema" type="text" maxlength="5000" class="form-input mt-2 w-full">
                                        @error('catalogoCursoTema') <span class="field-error">{{ $message }}</span> @enderror
                                    </label>
                                </div>
                                <div class="flex flex-wrap justify-end gap-3 border-t border-slate-100 pt-5">
                                    <button type="button" wire:click="cancelCatalogoCursoForm" class="rounded-xl border border-slate-300 px-5 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancelar</button>
                                    <button type="submit" class="rounded-xl bg-red-900 px-6 py-3 text-sm font-bold text-white hover:bg-red-950">Guardar capacitación</button>
                                </div>
                            </form>
                        @endif

                        <section class="space-y-4 rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                                <div>
                                    <h2 class="text-xl font-black text-slate-950">Catálogo de cursos disponibles</h2>
                                    <p class="mt-1 text-sm text-slate-500">{{ number_format($catalogoCursos->total()) }} cursos</p>
                                </div>
                                <input
                                    wire:model.live.debounce.350ms="catalogoCursoSearch"
                                    type="search"
                                    placeholder="Buscar sección, curso, tipo o instructor"
                                    class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm sm:max-w-md"
                                >
                            </div>

                            <div class="space-y-4">
                                @forelse ($catalogoCursos as $catalogo)
                                    <article wire:key="catalogo-curso-{{ $catalogo->id }}" class="rounded-2xl border border-slate-200 bg-slate-50/70 p-5">
                                        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                                            <div>
                                                <p class="text-xs font-black uppercase tracking-wider text-red-800">{{ $catalogo->seccion }}</p>
                                                @if (filled($catalogo->tipo))
                                                    <p class="mt-1 text-sm font-semibold text-slate-600">{{ $catalogo->tipo }}</p>
                                                @endif
                                                <h3 class="mt-1 text-lg font-black text-slate-950">{{ $catalogo->tema }}</h3>
                                                <p class="mt-1 text-sm text-slate-500">Instructor: {{ $catalogo->instructor }}</p>
                                            </div>
                                            <div class="flex flex-wrap gap-2">
                                                @can('update', $catalogo)
                                                    <button type="button" wire:click="editCatalogoCurso({{ $catalogo->id }})" class="rounded-lg border border-red-200 bg-white px-3 py-2 text-xs font-bold text-red-900 hover:bg-red-50">Editar</button>
                                                @endcan
                                            </div>
                                        </div>
                                    </article>
                                @empty
                                    <div class="rounded-2xl border border-dashed border-slate-300 px-6 py-12 text-center text-sm text-slate-500">No hay cursos en el catálogo que coincidan con la búsqueda.</div>
                                @endforelse
                            </div>
                            @if ($catalogoCursos->hasPages())
                                <div class="pt-2">{{ $catalogoCursos->links() }}</div>
                            @endif
                        </section>
                    </div>
                @elseif ($section === 'cursos-realizados')
                    <div class="space-y-6">
                        <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                            <div>
                                <p class="text-xs font-bold uppercase tracking-[0.2em] text-red-800">Historial de trabajadores</p>
                                <h1 class="mt-2 text-3xl font-black text-slate-950">Cursos realizados por trabajadores</h1>
                                <p class="mt-2 text-sm text-slate-500">Asigna un curso del catálogo y adjunta la constancia entregada.</p>
                            </div>
                            @can('create', \App\Models\Curso::class)
                                @if (! $cursoFormOpen)
                                    <button type="button" wire:click="createCurso" class="rounded-xl bg-red-900 px-5 py-3 text-sm font-bold text-white shadow-md hover:bg-red-950">Registrar curso realizado</button>
                                @endif
                            @endcan
                        </header>

                        @if ($cursoFormOpen)
                            <form wire:submit="saveCurso" class="space-y-6 rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                                <h2 class="text-xl font-black text-slate-950">{{ $cursoId ? 'Editar curso realizado' : 'Nuevo curso realizado' }}</h2>
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <label>
                                        <span class="text-sm font-semibold text-slate-700">Trabajador</span>
                                        <select wire:model="cursoTrabajadorId" class="form-input mt-2 w-full">
                                            <option value="">Selecciona un trabajador</option>
                                            @foreach ($trabajadoresParaCursos as $worker)
                                                <option value="{{ $worker->id }}">{{ $worker->nt }} · {{ $worker->nombre }} {{ $worker->apellido_paterno }} {{ $worker->apellido_materno }}</option>
                                            @endforeach
                                        </select>
                                        @error('cursoTrabajadorId') <span class="field-error">{{ $message }}</span> @enderror
                                    </label>
                                    <label>
                                        <span class="text-sm font-semibold text-slate-700">Curso del catálogo</span>
                                        <select wire:model="cursoCatalogoId" class="form-input mt-2 w-full">
                                            <option value="">Selecciona un curso</option>
                                            @foreach ($catalogosParaAsignar as $catalogo)
                                                <option value="{{ $catalogo->id }}">{{ $catalogo->seccion }} · {{ $catalogo->tipo ? $catalogo->tipo.' · ' : '' }}{{ $catalogo->tema }} — {{ $catalogo->instructor }}</option>
                                            @endforeach
                                        </select>
                                        @error('cursoCatalogoId') <span class="field-error">{{ $message }}</span> @enderror
                                    </label>
                                    <label class="sm:col-span-2">
                                        <span class="text-sm font-semibold text-slate-700">Constancia entregada por el trabajador (PDF, JPG o PNG; máximo 5 MB)</span>
                                        <input wire:model="cursoConstancia" type="file" accept=".pdf,.jpg,.jpeg,.png" class="form-input mt-2 w-full">
                                        @error('cursoConstancia') <span class="field-error">{{ $message }}</span> @enderror
                                        <span wire:loading wire:target="cursoConstancia" class="mt-2 block text-sm text-slate-500">Subiendo constancia…</span>
                                    </label>
                                </div>
                                @if ($cursoActual?->constancia_path)
                                    <a href="{{ route('cursos.constancia', $cursoActual) }}" target="_blank" rel="noopener" class="inline-flex text-sm font-bold text-red-900 underline hover:text-red-700">Ver constancia actual</a>
                                @endif
                                <div class="flex flex-wrap justify-end gap-3 border-t border-slate-100 pt-5">
                                    <button type="button" wire:click="cancelCursoForm" class="rounded-xl border border-slate-300 px-5 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancelar</button>
                                    <button type="submit" class="rounded-xl bg-red-900 px-6 py-3 text-sm font-bold text-white hover:bg-red-950">{{ $cursoId ? 'Guardar cambios' : 'Guardar curso realizado' }}</button>
                                </div>
                            </form>
                        @endif

                        <section class="space-y-4 rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                                <div>
                                    <h2 class="text-xl font-black text-slate-950">Historial de cursos realizados</h2>
                                    <p class="mt-1 text-sm text-slate-500">{{ number_format($cursos->total()) }} registros</p>
                                </div>
                                <input wire:model.live.debounce.350ms="cursoSearch" type="search" placeholder="Buscar trabajador, NT, curso o instructor" class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm sm:max-w-md">
                            </div>
                            <div class="space-y-4">
                                @forelse ($cursos as $curso)
                                    <article wire:key="curso-realizado-{{ $curso->id }}" class="rounded-2xl border border-slate-200 bg-slate-50/70 p-5">
                                        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                                            <div>
                                                <p class="text-xs font-black uppercase tracking-wider text-red-800">{{ $curso->seccion ?: 'Sección no registrada' }}</p>
                                                @if (filled($curso->tipo))
                                                    <p class="mt-1 text-sm font-semibold text-slate-600">{{ $curso->tipo }}</p>
                                                @endif
                                                <h3 class="mt-1 text-lg font-black text-slate-950">{{ $curso->tema }}</h3>
                                                <p class="mt-2 text-sm font-semibold text-slate-700">{{ $curso->trabajador?->nt }} · {{ $curso->trabajador?->nombre }} {{ $curso->trabajador?->apellido_paterno }} {{ $curso->trabajador?->apellido_materno }}</p>
                                                <p class="mt-1 text-sm text-slate-500">Instructor: {{ $curso->instructor ?: '—' }}</p>
                                            </div>
                                            <div class="flex flex-wrap gap-2">
                                                @can('update', $curso)
                                                    <button type="button" wire:click="editCurso({{ $curso->id }})" class="rounded-lg border border-red-200 bg-white px-3 py-2 text-xs font-bold text-red-900 hover:bg-red-50">Editar</button>
                                                @endcan
                                            </div>
                                        </div>
                                        @if ($curso->constancia_path && auth()->user()->can('view', $curso))
                                            <a href="{{ route('cursos.constancia', $curso) }}" target="_blank" rel="noopener" class="mt-4 inline-flex rounded-lg bg-red-900 px-4 py-2 text-sm font-bold text-white hover:bg-red-950">Ver constancia</a>
                                        @else
                                            <p class="mt-4 text-sm text-slate-500">Sin constancia adjunta.</p>
                                        @endif
                                    </article>
                                @empty
                                    <div class="rounded-2xl border border-dashed border-slate-300 px-6 py-12 text-center text-sm text-slate-500">No hay cursos realizados que coincidan con la búsqueda.</div>
                                @endforelse
                            </div>
                            @if ($cursos->hasPages())
                                <div class="pt-2">{{ $cursos->links() }}</div>
                            @endif
                        </section>
                    </div>
                @endif

                @if ($section === 'reportes')
                    <livewire:reportes.generador />
                @endif

                {{-- Inicio --}}
                @if ($section === 'inicio')

                    <div class="mb-8">
                        <p class="text-xs font-bold uppercase tracking-[0.2em] text-red-800">
                            Panel de Psicología
                        </p>

                        <h1 class="mt-2 text-4xl font-black text-slate-950">
                            Psicología Laboral
                        </h1>

                        <p class="mt-3 text-sm text-slate-500">
                            Consulta trabajadores autorizados y gestiona sus evaluaciones psicológicas.
                        </p>
                    </div>

                    <div class="mb-8 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        @foreach ([
                            ['Trabajadores registrados', $trabajadoresRegistrados, 'Personal en el padrón global'],
                            ['Evaluaciones realizadas', $evaluacionesRealizadas, 'Registros de Psicología'],
                            ['Evaluaciones del mes', $evaluacionesDelMes, 'Según fecha de evaluación'],
                            ['Trabajadores sin evaluación', $trabajadoresSinEvaluacion, 'Personas sin registros psicológicos'],
                        ] as [$label, $value, $description])
                            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                                <p class="text-sm font-semibold text-slate-500">{{ $label }}</p>
                                <p class="mt-3 text-3xl font-black text-red-900">{{ $value }}</p>
                                <p class="mt-2 text-xs text-slate-500">{{ $description }}</p>
                            </article>
                        @endforeach
                    </div>

                    <div class="mb-8 grid grid-cols-1 gap-6 xl:grid-cols-2">
                        <section class="rounded-3xl border border-slate-200 bg-white shadow-sm">
                            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-5">
                                <div>
                                    <h2 class="text-xl font-bold text-slate-950">
                                        Evaluaciones psicológicas recientes
                                    </h2>
                                    <p class="mt-1 text-sm text-slate-500">
                                        Registros autorizados, ordenados por fecha de evaluación.
                                    </p>
                                </div>
                                <span class="rounded-full bg-red-50 px-3 py-1 text-sm font-bold text-red-900">
                                    {{ $evaluacionesRecientes->count() }}
                                </span>
                            </div>

                            <div class="divide-y divide-slate-100">
                                @forelse ($evaluacionesRecientes as $evaluacion)
                                    <article class="flex flex-col gap-4 px-6 py-5 sm:flex-row sm:items-center sm:justify-between">
                                        <div class="min-w-0">
                                            <h3 class="truncate font-semibold text-slate-900">
                                                {{ $evaluacion->trabajador->nombre }}
                                                {{ $evaluacion->trabajador->apellido_paterno }}
                                                {{ $evaluacion->trabajador->apellido_materno }}
                                            </h3>
                                            <p class="mt-1 text-sm text-slate-500">
                                                NT: {{ $evaluacion->trabajador->nt ?? '—' }}
                                                <span class="mx-1 text-slate-300">·</span>
                                                Evaluación: {{ $evaluacion->fecha_eval?->format('d/m/Y') ?? '—' }}
                                            </p>
                                        </div>

                                        <div class="flex shrink-0 flex-wrap gap-2">
                                            <a
                                                href="{{ route('trabajadores.expediente', ['trabajador' => $evaluacion->trabajador, 'origen' => 'psicologia']) }}"
                                                class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50"
                                            >
                                                Abrir expediente
                                            </a>
                                            <button
                                                type="button"
                                                wire:click="openEvaluations({{ $evaluacion->trabajador_id }})"
                                                class="rounded-lg bg-red-900 px-3 py-2 text-xs font-bold text-white hover:bg-red-950"
                                            >
                                                Gestionar evaluaciones
                                            </button>
                                        </div>
                                    </article>
                                @empty
                                    <p class="px-6 py-12 text-center text-sm text-slate-500">
                                        No hay evaluaciones psicológicas registradas.
                                    </p>
                                @endforelse
                            </div>
                        </section>

                        <section class="rounded-3xl border border-slate-200 bg-white shadow-sm">
                            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-5">
                                <div>
                                    <h2 class="text-xl font-bold text-slate-950">
                                        Trabajadores sin evaluación psicológica
                                    </h2>
                                    <p class="mt-1 text-sm text-slate-500">
                                        Trabajadores únicos sin registros de evaluación.
                                    </p>
                                </div>
                                <span class="rounded-full bg-amber-50 px-3 py-1 text-sm font-bold text-amber-900">
                                    {{ $trabajadoresSinEvaluacion }}
                                </span>
                            </div>

                            <div class="divide-y divide-slate-100">
                                @forelse ($trabajadoresPendientes as $trabajador)
                                    <article class="flex flex-col gap-4 px-6 py-5 sm:flex-row sm:items-center sm:justify-between">
                                        <div class="min-w-0">
                                            <h3 class="font-semibold text-slate-900">
                                                {{ $trabajador->nombre }}
                                                {{ $trabajador->apellido_paterno }}
                                                {{ $trabajador->apellido_materno }}
                                            </h3>
                                            <p class="mt-1 text-sm text-slate-500">
                                                NT: {{ $trabajador->nt ?? '—' }}
                                            </p>
                                            @can('viewAny', App\Models\HistorialTrabajador::class)
                                                @php
                                                    $historialActual = $trabajador->historialLaboral->first();
                                                @endphp
                                                <p class="mt-1 text-sm text-slate-500">
                                                    Puesto: {{ $historialActual?->puesto?->nombre ?? 'Sin puesto vigente' }}
                                                </p>
                                                <p class="mt-1 text-xs text-slate-500">
                                                    Ingreso laboral:
                                                    {{ $historialActual?->fecha_inicio?->format('d/m/Y') ?? '—' }}
                                                </p>
                                            @endcan
                                        </div>

                                        <button
                                            type="button"
                                            wire:click="openEvaluations({{ $trabajador->id }})"
                                            class="shrink-0 rounded-lg bg-red-900 px-3 py-2 text-xs font-bold text-white hover:bg-red-950"
                                        >
                                            Gestionar evaluaciones
                                        </button>
                                    </article>
                                @empty
                                    <p class="px-6 py-12 text-center text-sm text-slate-500">
                                        Todos los trabajadores tienen al menos una evaluación registrada.
                                    </p>
                                @endforelse
                            </div>
                        </section>
                    </div>

                    <section class="mb-8 rounded-3xl border border-red-100 bg-white p-6 shadow-sm">
                        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <h2 class="text-lg font-bold text-slate-950">Accesos rápidos</h2>
                                <p class="mt-1 text-sm text-slate-500">
                                    Consulta el directorio o selecciona un trabajador para gestionar sus evaluaciones.
                                </p>
                            </div>
                            <div class="flex flex-wrap gap-3">
                                <button
                                    type="button"
                                    wire:click="openSection('expedientes')"
                                    class="rounded-xl border border-slate-200 px-4 py-3 text-sm font-bold text-slate-700 hover:bg-slate-50"
                                >
                                    Ver trabajadores
                                </button>
                                <button
                                    type="button"
                                    wire:click="openSection('expedientes')"
                                    class="rounded-xl bg-red-900 px-4 py-3 text-sm font-bold text-white hover:bg-red-950"
                                >
                                    Gestionar evaluaciones
                                </button>
                            </div>
                        </div>
                    </section>

                    @can('viewAny', App\Models\HistorialTrabajador::class)
                    <div class="space-y-8">

                        <section class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
                            <div class="border-b border-slate-100 px-6 py-5">
                                <h2 class="text-xl font-bold text-slate-950">
                                    Altas laborales recientes
                                </h2>
                            </div>

                            <table class="min-w-full divide-y divide-slate-200">
                                <thead class="bg-slate-50">
                                    <tr class="text-left text-xs font-bold uppercase text-slate-500">
                                        <th class="px-6 py-4">Trabajador</th>
                                        <th class="px-6 py-4">NT</th>
                                        <th class="px-6 py-4">Obra</th>
                                        <th class="px-6 py-4">Puesto</th>
                                        <th class="px-6 py-4">Fecha de alta</th>
                                        <th class="px-6 py-4">Acción</th>
                                    </tr>
                                </thead>

                                <tbody class="divide-y divide-slate-100">
                                    @forelse ($altasRecientes as $historial)
                                        <tr>
                                            <td class="px-6 py-4 text-sm font-semibold text-slate-900">
                                                {{ $historial->trabajador?->nombre }}
                                                {{ $historial->trabajador?->apellido_paterno }}
                                                {{ $historial->trabajador?->apellido_materno }}
                                            </td>

                                            <td class="px-6 py-4 text-sm">
                                                {{ $historial->trabajador?->nt }}
                                            </td>

                                            <td class="px-6 py-4 text-sm">
                                                {{ $historial->obra?->nombre ?? 'Sin obra' }}
                                            </td>

                                            <td class="px-6 py-4 text-sm">
                                                {{ $historial->puesto?->nombre ?? 'Sin puesto' }}
                                            </td>

                                            <td class="px-6 py-4 text-sm">
                                                {{ $historial->fecha_inicio?->format('d/m/Y') }}
                                            </td>

                                            <td class="px-6 py-4">
                                                <a href="{{ route('trabajadores.expediente', ['trabajador' => $historial->trabajador, 'origen' => 'psicologia']) }}" class="text-sm font-semibold text-red-800 hover:text-red-950">
                                                    Abrir expediente
                                                </a>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="px-6 py-12 text-center text-sm text-slate-500">
                                                No hay altas laborales registradas.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </section>

                        <section class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
                            <div class="border-b border-slate-100 px-6 py-5">
                                <h2 class="text-xl font-bold text-slate-950">
                                    Bajas laborales recientes
                                </h2>
                            </div>

                            <table class="min-w-full divide-y divide-slate-200">
                                <thead class="bg-slate-50">
                                    <tr class="text-left text-xs font-bold uppercase text-slate-500">
                                        <th class="px-6 py-4">Trabajador</th>
                                        <th class="px-6 py-4">NT</th>
                                        <th class="px-6 py-4">Obra</th>
                                        <th class="px-6 py-4">Fecha de baja</th>
                                        <th class="px-6 py-4">Acción</th>
                                    </tr>
                                </thead>

                                <tbody class="divide-y divide-slate-100">
                                    @forelse ($bajasRecientes as $historial)
                                        <tr>
                                            <td class="px-6 py-4 text-sm font-semibold text-slate-900">
                                                {{ $historial->trabajador?->nombre }}
                                                {{ $historial->trabajador?->apellido_paterno }}
                                            </td>

                                            <td class="px-6 py-4 text-sm">
                                                {{ $historial->trabajador?->nt }}
                                            </td>

                                            <td class="px-6 py-4 text-sm">
                                                {{ $historial->obra?->nombre ?? 'Sin obra' }}
                                            </td>

                                            <td class="px-6 py-4 text-sm">
                                                {{ $historial->fecha_fin?->format('d/m/Y') }}
                                            </td>

                                            <td class="px-6 py-4">
                                                <a href="{{ route('trabajadores.expediente', ['trabajador' => $historial->trabajador, 'origen' => 'psicologia']) }}" class="text-sm font-semibold text-red-800 hover:text-red-950">
                                                    Abrir expediente
                                                </a>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="px-6 py-12 text-center text-sm text-slate-500">
                                                No hay bajas laborales registradas.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </section>

                    </div>
                    @endcan

                @endif

                {{-- Expedientes --}}
                @if ($section === 'expedientes')

                    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">

                        <div>
                            <p class="text-xs font-bold uppercase tracking-[0.2em] text-red-800">
                                Psicología laboral
                            </p>

                            <h1 class="mt-2 text-3xl font-black text-slate-950">
                                Expedientes de trabajadores
                            </h1>
                        </div>

                        <input
                            wire:model.live.debounce.350ms="search"
                            type="search"
                            placeholder="Nombre, NT, CURP, RFC..."
                            class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none focus:border-red-700 focus:ring-4 focus:ring-red-700/10 sm:w-96"
                        >

                    </div>

                    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                            <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Trabajadores encontrados</p>
                            <p class="mt-2 text-2xl font-black text-red-900">{{ $trabajadores->total() }}</p>
                        </article>
                        <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                            <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Evaluaciones registradas</p>
                            <p class="mt-2 text-2xl font-black text-red-900">{{ $evaluacionesRealizadas }}</p>
                        </article>
                        <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                            <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Sin evaluación</p>
                            <p class="mt-2 text-2xl font-black text-red-900">{{ $trabajadoresSinEvaluacion }}</p>
                        </article>
                    </div>

                    <div class="overflow-x-auto rounded-3xl border border-slate-200 bg-white shadow-sm">

                        <table class="min-w-full divide-y divide-slate-200">
                            <thead class="bg-slate-50">
                                <tr class="text-left text-xs font-bold uppercase tracking-wide text-slate-500">
                                    <th class="px-6 py-4">Trabajador</th>
                                    <th class="px-6 py-4">NT</th>
                                    <th class="px-6 py-4">NSS</th>
                                    <th class="px-6 py-4">CURP</th>
                                    <th class="px-6 py-4">Disponibilidad laboral</th>
                                    <th class="px-6 py-4">Evaluaciones</th>
                                    <th class="px-6 py-4">Acción</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-slate-100">
                                @forelse ($trabajadores as $trabajador)
                                    <tr wire:key="trabajador-psicologia-{{ $trabajador->id }}">
                                        <td class="px-6 py-4 text-sm font-semibold text-slate-900">
                                            {{ $trabajador->nombre }}
                                            {{ $trabajador->apellido_paterno }}
                                            {{ $trabajador->apellido_materno }}
                                        </td>

                                        <td class="px-6 py-4 text-sm">
                                            {{ $trabajador->nt }}
                                        </td>

                                        <td class="px-6 py-4 text-sm">
                                            {{ $trabajador->nss ?? '—' }}
                                        </td>

                                        <td class="px-6 py-4 text-sm">
                                            {{ $trabajador->curp }}
                                        </td>

                                        <td class="px-6 py-4">
                                            @php
                                                $availability = $trabajador->disponibilidadLaboral();
                                                $availabilityLabel = $availability === 'Próximo inicio laboral' ? 'No disponible' : $availability;
                                            @endphp
                                            <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-bold {{ $availabilityLabel === 'Incapacitado' ? 'bg-amber-100 text-amber-900' : ($availabilityLabel === 'Disponible' ? 'bg-emerald-50 text-emerald-800' : 'bg-slate-100 text-slate-700') }}">
                                                {{ $availabilityLabel }}
                                            </span>
                                        </td>

                                        <td class="px-6 py-4">
                                            <span class="rounded-full bg-red-50 px-3 py-1 text-xs font-bold text-red-800">
                                                {{ $trabajador->psicologias_count }}
                                            </span>
                                        </td>

                                        <td class="px-6 py-4">
                                            <div class="flex flex-wrap gap-2">
                                                <a
                                                    href="{{ route('trabajadores.expediente', ['trabajador' => $trabajador, 'origen' => 'psicologia']) }}"
                                                    class="rounded-lg bg-red-900 px-3 py-2 text-xs font-bold text-white hover:bg-red-950"
                                                >
                                                    Abrir expediente
                                                </a>
                                                <button
                                                    type="button"
                                                    wire:click="openEvaluations({{ $trabajador->id }})"
                                                    class="rounded-lg bg-slate-100 px-3 py-2 text-xs font-bold text-slate-700 hover:bg-slate-200"
                                                >
                                                    Gestionar evaluaciones
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="px-6 py-16 text-center text-sm text-slate-500">
                                            No se encontraron trabajadores.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>

                        @if ($trabajadores->hasPages())
                            <div class="border-t border-slate-100 px-6 py-4">
                                {{ $trabajadores->links() }}
                            </div>
                        @endif

                    </div>

                @endif

                {{-- Evaluaciones del trabajador --}}
                @if ($section === 'evaluacion-trabajador' && $trabajadorSeleccionado)

                    <div class="mb-7 flex items-center justify-between">

                        <div>
                            <button
                                type="button"
                                wire:click="openSection('expedientes')"
                                class="mb-3 text-sm font-semibold text-red-800"
                            >
                                ← Volver a trabajadores
                            </button>

                            <h1 class="text-3xl font-black text-slate-950">
                                Evaluaciones psicológicas · {{ $trabajadorSeleccionado->nombre }}
                                {{ $trabajadorSeleccionado->apellido_paterno }}
                                {{ $trabajadorSeleccionado->apellido_materno }}
                            </h1>

                            <p class="mt-2 text-sm text-slate-500">
                                NT: {{ $trabajadorSeleccionado->nt }}
                                · CURP: {{ $trabajadorSeleccionado->curp }}
                            </p>
                        </div>

                        <div class="rounded-2xl border border-slate-200 bg-white px-5 py-4 text-right shadow-sm">
                            <p class="text-xs font-bold uppercase text-slate-400">
                                Evaluaciones
                            </p>

                            <p class="mt-1 text-3xl font-black text-red-900">
                                {{ $evaluaciones?->total() ?? 0 }}
                            </p>
                        </div>

                    </div>

                    @if (auth()->user()->can('create', App\Models\Psicologia::class) || $canUpdateCurrentEvaluation)

                        <form
                            wire:submit="{{ $evaluacionId ? 'updateEvaluacion' : 'saveEvaluacion' }}"
                            class="mb-8 rounded-3xl border border-slate-200 bg-white p-7 shadow-sm"
                        >
                            <h2 class="mb-6 text-xl font-bold text-slate-950">
                                {{ $evaluacionId ? 'Editar evaluación' : 'Nueva evaluación psicológica' }}
                            </h2>

                            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">

                                <label>
                                    <span class="text-sm font-semibold text-slate-700">
                                        Inteligencia
                                    </span>
                                    <input wire:model="inteligencia" type="text" maxlength="200" class="form-input mt-2 w-full">
                                    @error('inteligencia') <span class="field-error">{{ $message }}</span> @enderror
                                </label>

                                <label>
                                    <span class="text-sm font-semibold text-slate-700">
                                        Niveles DA
                                    </span>
                                    <input wire:model="niveles_da" type="text" maxlength="200" class="form-input mt-2 w-full">
                                    @error('niveles_da') <span class="field-error">{{ $message }}</span> @enderror
                                </label>

                                <label>
                                    <span class="text-sm font-semibold text-slate-700">
                                        Personalidad
                                    </span>
                                    <input wire:model="personalidad" type="text" maxlength="200" class="form-input mt-2 w-full">
                                    @error('personalidad') <span class="field-error">{{ $message }}</span> @enderror
                                </label>

                                <label>
                                    <span class="text-sm font-semibold text-slate-700">
                                        Competencias
                                    </span>
                                    <input wire:model="competencias" type="text" maxlength="200" class="form-input mt-2 w-full">
                                    @error('competencias') <span class="field-error">{{ $message }}</span> @enderror
                                </label>

                                <label>
                                    <span class="text-sm font-semibold text-slate-700">
                                        Niveles DAN
                                    </span>

                                    <select wire:model="niveles_dan" class="form-input mt-2 w-full">
                                        <option value="">Selecciona</option>
                                        <option value="si">Sí</option>
                                        <option value="no">No</option>
                                    </select>

                                    @error('niveles_dan') <span class="field-error">{{ $message }}</span> @enderror
                                </label>

                                <label>
                                    <span class="text-sm font-semibold text-slate-700">
                                        Comportamiento
                                    </span>
                                    <input wire:model="comportamiento" type="text" class="form-input mt-2 w-full">
                                    @error('comportamiento') <span class="field-error">{{ $message }}</span> @enderror
                                </label>

                                <label>
                                    <span class="text-sm font-semibold text-slate-700">
                                        Fecha de evaluación
                                    </span>
                                    <input wire:model="fecha_eval" type="date" class="form-input mt-2 w-full">
                                    @error('fecha_eval') <span class="field-error">{{ $message }}</span> @enderror
                                </label>

                            </div>

                            <div class="mt-6 flex justify-end gap-3">

                                @if ($evaluacionId)
                                    <button
                                        type="button"
                                        wire:click="cancelEvaluacion"
                                        class="rounded-xl border border-slate-300 px-5 py-3 text-sm font-semibold text-slate-700"
                                    >
                                        Cancelar edición
                                    </button>
                                @endif

                                <button
                                    type="submit"
                                    class="rounded-xl bg-red-900 px-6 py-3 text-sm font-semibold text-white hover:bg-red-800"
                                >
                                    {{ $evaluacionId ? 'Guardar cambios' : 'Registrar evaluación' }}
                                </button>

                            </div>

                        </form>

                    @endif

                    <div class="space-y-4">

                        @forelse ($evaluaciones as $evaluacion)

                            <article class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">

                                <div class="flex items-start justify-between">

                                    <div>
                                        <p class="text-xs font-bold uppercase tracking-wide text-red-800">
                                            Evaluación psicológica
                                        </p>

                                        <h3 class="mt-1 text-xl font-bold text-slate-950">
                                            {{ $evaluacion->fecha_eval?->format('d/m/Y') }}
                                        </h3>
                                    </div>

                                    <div class="flex gap-2">

                                        @can('update', $evaluacion)
                                            <button
                                                type="button"
                                                wire:click="editEvaluacion({{ $evaluacion->id }})"
                                                class="rounded-lg bg-amber-50 px-3 py-2 text-xs font-bold text-amber-700"
                                            >
                                                Editar
                                            </button>
                                        @endcan

                                        @can('delete', $evaluacion)
                                            <button
                                                type="button"
                                                wire:click="deleteEvaluacion({{ $evaluacion->id }})"
                                                wire:confirm="¿Eliminar esta evaluación?"
                                                class="rounded-lg bg-red-50 px-3 py-2 text-xs font-bold text-red-800"
                                            >
                                                Eliminar
                                            </button>
                                        @endcan

                                    </div>

                                </div>

                                <dl class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">

                                    <div class="rounded-2xl border border-slate-100 bg-slate-50 p-4">
                                        <dt class="text-xs font-bold uppercase text-slate-400">Inteligencia</dt>
                                        <dd class="mt-1 text-sm text-slate-700">{{ $evaluacion->inteligencia }}</dd>
                                    </div>

                                    <div class="rounded-2xl border border-slate-100 bg-slate-50 p-4">
                                        <dt class="text-xs font-bold uppercase text-slate-400">Niveles DA</dt>
                                        <dd class="mt-1 text-sm text-slate-700">{{ $evaluacion->niveles_da }}</dd>
                                    </div>

                                    <div class="rounded-2xl border border-slate-100 bg-slate-50 p-4">
                                        <dt class="text-xs font-bold uppercase text-slate-400">Personalidad</dt>
                                        <dd class="mt-1 text-sm text-slate-700">{{ $evaluacion->personalidad }}</dd>
                                    </div>

                                    <div class="rounded-2xl border border-slate-100 bg-slate-50 p-4">
                                        <dt class="text-xs font-bold uppercase text-slate-400">Competencias</dt>
                                        <dd class="mt-1 text-sm text-slate-700">{{ $evaluacion->competencias }}</dd>
                                    </div>

                                    <div class="rounded-2xl border border-slate-100 bg-slate-50 p-4">
                                        <dt class="text-xs font-bold uppercase text-slate-400">Niveles DAN</dt>
                                        <dd class="mt-1 text-sm text-slate-700">
                                            {{ $evaluacion->niveles_dan === 'si' ? 'Sí' : 'No' }}
                                        </dd>
                                    </div>

                                    <div class="rounded-2xl border border-slate-100 bg-slate-50 p-4">
                                        <dt class="text-xs font-bold uppercase text-slate-400">Comportamiento</dt>
                                        <dd class="mt-1 text-sm text-slate-700">{{ $evaluacion->comportamiento }}</dd>
                                    </div>

                                </dl>

                            </article>

                        @empty

                            <div class="rounded-3xl border border-dashed border-slate-300 bg-white px-6 py-16 text-center text-sm text-slate-500">
                                Este trabajador todavía no tiene evaluaciones psicológicas.
                            </div>

                        @endforelse

                        @if ($evaluaciones?->hasPages())
                            <div>
                                {{ $evaluaciones->links() }}
                            </div>
                        @endif

                    </div>

                @endif

            </main>

        </section>

    </div>

</div>