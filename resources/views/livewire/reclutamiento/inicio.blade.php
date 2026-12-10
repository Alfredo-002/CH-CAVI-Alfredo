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

    <div class="relative flex min-h-screen">

        {{-- Sidebar --}}
        <aside class="flex w-72 shrink-0 flex-col border-r border-slate-200 bg-white/95 shadow-xl shadow-slate-900/5 backdrop-blur-xl">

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

                    <h2 class="mt-1 text-2xl font-black text-slate-950">
                        Reclutamiento
                    </h2>

                    <div class="mt-3 h-1 w-12 rounded-full bg-red-800"></div>

                </div>

            </div>

            <nav class="flex-1 space-y-1.5 px-4 py-6">

                <button
                    type="button"
                    wire:click="openSection('inicio')"
                    class="{{ $section === 'inicio'
                        ? 'flex w-full items-center rounded-xl bg-red-900 px-4 py-3 text-left text-sm font-semibold text-white shadow-md shadow-red-900/15'
                        : 'flex w-full items-center rounded-xl px-4 py-3 text-left text-sm font-medium text-slate-600 transition hover:bg-red-50 hover:text-red-900' }}"
                >
                    Inicio
                </button>

                @can('viewAny', \App\Models\Trabajador::class)
                    <button
                        type="button"
                        wire:click="openSection('trabajadores')"
                        class="{{ $section === 'trabajadores'
                            ? 'flex w-full items-center rounded-xl bg-red-900 px-4 py-3 text-left text-sm font-semibold text-white shadow-md shadow-red-900/15'
                            : 'flex w-full items-center rounded-xl px-4 py-3 text-left text-sm font-medium text-slate-600 transition hover:bg-red-50 hover:text-red-900' }}"
                    >
                        Trabajadores
                    </button>
                @endcan

                @php
                    $canViewCatalogos =
                        auth()->user()->can('viewAny', \App\Models\Obra::class)
                        || auth()->user()->can('create', \App\Models\Obra::class)
                        || auth()->user()->can('viewAny', \App\Models\Departamento::class)
                        || auth()->user()->can('create', \App\Models\Departamento::class)
                        || auth()->user()->can('viewAny', \App\Models\Puesto::class)
                        || auth()->user()->can('create', \App\Models\Puesto::class);
                @endphp

                @if ($canViewCatalogos)
                    <button
                        type="button"
                        wire:click="openSection('catalogos')"
                        class="{{ $section === 'catalogos'
                            ? 'flex w-full items-center rounded-xl bg-red-900 px-4 py-3 text-left text-sm font-semibold text-white shadow-md shadow-red-900/15'
                            : 'flex w-full items-center rounded-xl px-4 py-3 text-left text-sm font-medium text-slate-600 transition hover:bg-red-50 hover:text-red-900' }}"
                    >
                        Catálogos
                    </button>
                @endif

                @can('create', \App\Models\Trabajador::class)
                    <a
                        href="{{ route('trabajadores.index', ['crear' => 1]) }}"
                        class="flex w-full items-center rounded-xl px-4 py-3 text-left text-sm font-semibold text-red-900 transition hover:bg-red-50"
                    >
                        + Registrar trabajador
                    </a>
                @endcan

                @can('viewAny', \App\Models\Trabajador::class)
                    <div class="my-4 border-t border-slate-100"></div>

                    <button
                        type="button"
                        wire:click="openSection('reportes')"
                        class="{{ $section === 'reportes'
                            ? 'flex w-full items-center rounded-xl bg-red-900 px-4 py-3 text-left text-sm font-semibold text-white shadow-md shadow-red-900/15'
                            : 'flex w-full items-center rounded-xl px-4 py-3 text-left text-sm font-medium text-slate-600 transition hover:bg-red-50 hover:text-red-900' }}"
                    >
                        Reportes
                    </button>
                @endcan

            </nav>

            <div class="border-t border-slate-100 p-4">

                <div class="rounded-2xl bg-slate-50 p-4">

                    <p class="text-sm font-semibold text-slate-900">
                        {{ auth()->user()->name }}
                    </p>

                    <p class="mt-1 text-xs text-slate-500">
                        {{ auth()->user()->gerencia?->nombre }}
                    </p>

                    <form
                        method="POST"
                        action="{{ route('logout') }}"
                        class="mt-4"
                    >
                        @csrf

                        <button
                            type="submit"
                            class="w-full rounded-lg border border-red-100 bg-red-50 px-3 py-2 text-sm font-semibold text-red-800 transition hover:bg-red-100"
                        >
                            Cerrar sesión
                        </button>
                    </form>

                </div>

            </div>

        </aside>

        {{-- Contenido principal --}}
        <section class="relative min-w-0 flex-1">

            <header class="border-b border-slate-200/80 bg-white/80 px-10 py-5 backdrop-blur-xl">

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
                            Gerencia · Reclutamiento
                        </p>

                    </div>

                </div>

            </header>

            <main class="px-10 py-8">

                @if (session('status'))
                    <div class="mb-6 rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm font-semibold text-emerald-800">
                        {{ session('status') }}
                    </div>
                @endif

                @error('catalogAction')
                    <div role="alert" class="mb-6 rounded-2xl border border-red-200 bg-red-50 px-5 py-4 text-sm font-semibold text-red-800">
                        {{ $message }}
                    </div>
                @enderror

                @if ($section === 'reportes')
                    <livewire:reportes.generador />
                @endif

                {{-- INICIO --}}
                @if ($section === 'inicio')

                    <div class="mb-8 flex items-end justify-between gap-6">

                        <div>

                            <p class="text-xs font-bold uppercase tracking-[0.2em] text-red-800">
                                Panel de Reclutamiento
                            </p>

                            <h1 class="mt-2 text-4xl font-black text-slate-950">
                                Reclutamiento
                            </h1>

                            <p class="mt-3 max-w-3xl text-sm leading-6 text-slate-500">
                                Registra trabajadores directamente y administra los catálogos necesarios para la incorporación de personal.
                            </p>

                        </div>

                        @can('create', \App\Models\Trabajador::class)
                            <button
                                type="button"
                                wire:click="registrarTrabajador"
                                wire:loading.attr="disabled"
                                wire:target="registrarTrabajador"
                                class="shrink-0 rounded-xl bg-red-900 px-6 py-3 text-sm font-bold text-white shadow-lg shadow-red-900/20 transition hover:bg-red-800 disabled:cursor-wait disabled:opacity-60"
                            >
                                <span wire:loading.remove wire:target="registrarTrabajador">
                                    Registrar trabajador
                                </span>

                                <span wire:loading wire:target="registrarTrabajador">
                                    Abriendo registro...
                                </span>
                            </button>
                        @endcan

                    </div>

                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">

                        @foreach ([
                            [
                                'label' => 'Trabajadores registrados',
                                'value' => $metricas['trabajadores'],
                                'color' => 'bg-red-800',
                            ],
                            [
                                'label' => 'Obras registradas',
                                'value' => $metricas['obras'],
                                'color' => 'bg-blue-600',
                            ],
                            [
                                'label' => 'Departamentos registrados',
                                'value' => $metricas['departamentos'],
                                'color' => 'bg-amber-500',
                            ],
                            [
                                'label' => 'Puestos registrados',
                                'value' => $metricas['puestos'],
                                'color' => 'bg-emerald-600',
                            ],
                        ] as $metrica)

                            <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">

                                <p class="text-sm font-semibold text-slate-500">
                                    {{ $metrica['label'] }}
                                </p>

                                <p class="mt-2 text-3xl font-black text-slate-950">
                                    {{ $metrica['value'] }}
                                </p>

                                <div class="mt-4 h-1 w-10 rounded-full {{ $metrica['color'] }}"></div>

                            </article>

                        @endforeach

                    </div>

                    <div class="mt-6 grid grid-cols-1 gap-6">

                        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">

                            <div class="flex items-center justify-between gap-4">

                                <h2 class="font-black text-slate-950">
                                    Trabajadores recientes
                                </h2>

                                @can('viewAny', \App\Models\Trabajador::class)
                                    <button
                                        type="button"
                                        wire:click="openSection('trabajadores')"
                                        class="text-sm font-bold text-red-900 hover:text-red-700"
                                    >
                                        Ver todos
                                    </button>
                                @endcan

                            </div>

                            <div class="mt-4 divide-y divide-slate-100">

                                @forelse ($trabajadoresRecientes as $trabajador)

                                    <div class="flex items-center justify-between gap-4 py-4">

                                        <div class="min-w-0">

                                            <p class="truncate text-sm font-semibold text-slate-900">
                                                {{ trim(
                                                    $trabajador->nombre
                                                    .' '
                                                    .$trabajador->apellido_paterno
                                                    .' '
                                                    .$trabajador->apellido_materno
                                                ) }}
                                            </p>

                                            <p class="mt-1 text-xs text-slate-500">
                                                NT: {{ $trabajador->nt }}
                                            </p>

                                        </div>

                                        @can('view', $trabajador)
                                            <a
                                                href="{{ route('trabajadores.expediente', $trabajador) }}"
                                                class="shrink-0 text-sm font-semibold text-red-900 hover:text-red-700"
                                            >
                                                Expediente
                                            </a>
                                        @endcan

                                    </div>

                                @empty

                                    <p class="py-8 text-center text-sm text-slate-500">
                                        No hay trabajadores registrados.
                                    </p>

                                @endforelse

                            </div>

                        </section>

                    </div>

                @endif

                {{-- TRABAJADORES --}}
                @if ($section === 'trabajadores')

                    <div class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">

                        <div>

                            <p class="text-xs font-bold uppercase tracking-[0.2em] text-red-800">
                                Reclutamiento
                            </p>

                            <h1 class="mt-2 text-3xl font-black text-slate-950">
                                Trabajadores
                            </h1>

                            <p class="mt-3 max-w-3xl text-sm leading-6 text-slate-500">
                                Directorio global. Cada trabajador se registra una sola vez y queda disponible para todas las gerencias autorizadas.
                            </p>

                        </div>

                        @can('create', \App\Models\Trabajador::class)
                            <button
                                type="button"
                                wire:click="registrarTrabajador"
                                wire:loading.attr="disabled"
                                wire:target="registrarTrabajador"
                                class="shrink-0 rounded-xl bg-red-900 px-6 py-3 text-sm font-bold text-white shadow-lg shadow-red-900/20 transition hover:bg-red-800 disabled:opacity-60"
                            >
                                Nuevo trabajador
                            </button>
                        @endcan

                    </div>

                    <div class="mt-6 flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:flex-row sm:items-end sm:justify-between">

                        <label class="block w-full sm:max-w-lg">

                            <span class="text-xs font-bold uppercase tracking-[0.16em] text-red-800">
                                Buscar trabajador
                            </span>

                            <input
                                wire:model.live.debounce.350ms="search"
                                type="search"
                                placeholder="Nombre, NT, CURP, NSS o lugar de nacimiento"
                                class="form-input mt-2 w-full"
                            >

                        </label>

                        <label class="block">

                            <span class="text-xs font-bold uppercase tracking-[0.16em] text-slate-500">
                                Registros
                            </span>

                            <select
                                wire:model.live="perPage"
                                class="form-input mt-2"
                            >
                                <option value="10">10</option>
                                <option value="25">25</option>
                                <option value="50">50</option>
                                <option value="100">100</option>
                            </select>

                        </label>

                    </div>

                    <div class="mt-6 overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">

                        <div class="overflow-x-auto">

                            <table class="w-full min-w-[70rem] text-left text-sm">

                                <thead class="bg-slate-50 text-xs font-bold uppercase tracking-wide text-slate-500">

                                    <tr>
                                        <th class="px-5 py-4">#</th>
                                        <th class="px-5 py-4">Trabajador</th>
                                        <th class="px-5 py-4">NT</th>
                                        <th class="px-5 py-4">CURP</th>
                                        <th class="px-5 py-4">Gerencia laboral</th>
                                        <th class="px-5 py-4">Departamento</th>
                                        <th class="px-5 py-4">Puesto</th>
                                        <th class="px-5 py-4">Obra</th>
                                        <th class="px-5 py-4">Disponibilidad laboral</th>
                                        <th class="px-5 py-4 text-right">Acciones</th>
                                    </tr>

                                </thead>

                                <tbody class="divide-y divide-slate-100">

                                    @forelse ($trabajadores as $index => $trabajador)

                                        @php
                                            $historialActual = $trabajador
                                                ->historialLaboral
                                                ->first();
                                        @endphp

                                        <tr
                                            wire:key="trabajador-reclutamiento-{{ $trabajador->id }}"
                                            class="transition hover:bg-slate-50/70"
                                        >

                                            <td class="px-5 py-4 text-slate-500">
                                                {{ $trabajadores->firstItem() + $index }}
                                            </td>

                                            <td class="px-5 py-4">

                                                <p class="font-semibold text-slate-900">
                                                    {{ trim(
                                                        $trabajador->nombre
                                                        .' '
                                                        .$trabajador->apellido_paterno
                                                        .' '
                                                        .$trabajador->apellido_materno
                                                    ) }}
                                                </p>

                                                <p class="mt-1 text-xs text-slate-500">
                                                    {{ $trabajador->lugar_nacimiento ?: 'Lugar no registrado' }}
                                                </p>

                                            </td>

                                            <td class="px-5 py-4 font-semibold text-slate-700">
                                                {{ $trabajador->nt }}
                                            </td>

                                            <td class="px-5 py-4 text-slate-600">
                                                {{ $trabajador->curp }}
                                            </td>

                                            <td class="px-5 py-4 text-slate-600">
                                                {{ $historialActual?->gerenciaTrabajador?->nombre ?? $historialActual?->gerencia?->nombre ?? '—' }}
                                            </td>

                                            <td class="px-5 py-4 text-slate-600">
                                                {{ $historialActual?->departamento?->nombre ?? '—' }}
                                            </td>

                                            <td class="px-5 py-4 text-slate-600">
                                                {{ $historialActual?->puesto?->nombre ?? '—' }}
                                            </td>

                                            <td class="px-5 py-4 text-slate-600">
                                                {{ $historialActual?->obra?->nombre ?? '—' }}
                                            </td>

                                            <td class="px-5 py-4">
                                                @php
                                                    $availability = $trabajador->disponibilidadLaboral();
                                                    $availabilityLabel = $availability === 'Próximo inicio laboral' ? 'No disponible' : $availability;
                                                @endphp
                                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-bold {{ $availabilityLabel === 'Incapacitado' ? 'bg-amber-100 text-amber-900' : ($availabilityLabel === 'Disponible' ? 'bg-emerald-50 text-emerald-800' : 'bg-slate-100 text-slate-700') }}">
                                                    {{ $availabilityLabel }}
                                                </span>
                                            </td>

                                            <td class="px-5 py-4 text-right">

                                                @can('view', $trabajador)
                                                    <a
                                                        href="{{ route('trabajadores.expediente', $trabajador) }}"
                                                        class="font-semibold text-red-900 hover:text-red-700"
                                                    >
                                                        Abrir expediente
                                                    </a>
                                                @endcan

                                            </td>

                                        </tr>

                                    @empty

                                        <tr>
                                            <td
                                                colspan="10"
                                                class="px-5 py-14 text-center text-slate-500"
                                            >
                                                No hay trabajadores registrados.
                                            </td>
                                        </tr>

                                    @endforelse

                                </tbody>

                            </table>

                        </div>

                        @if ($trabajadores->hasPages())
                            <div class="border-t border-slate-100 px-5 py-4">
                                {{ $trabajadores->links() }}
                            </div>
                        @endif

                    </div>

                @endif

                {{-- CATÁLOGOS --}}
                @if ($section === 'catalogos')

                    <div class="mb-8">

                        <p class="text-xs font-bold uppercase tracking-[0.2em] text-red-800">
                            Catálogos
                        </p>

                        <h1 class="mt-2 text-3xl font-black text-slate-950">
                            Catálogos de Reclutamiento
                        </h1>

                        <p class="mt-3 max-w-3xl text-sm leading-6 text-slate-500">
                            Administra Obras, Departamentos y Puestos utilizados en el historial laboral inicial.
                        </p>

                    </div>

                    @php
                        $catalogCards = [
                            [
                                'key' => 'obras',
                                'title' => 'Obras',
                                'description' => 'Obras disponibles para asignaciones laborales.',
                                'items' => $obrasCatalogo,
                                'count' => $obrasCount,
                                'input' => 'obraNombre',
                                'editing' => $obraId !== null,
                                'show' => $showObras,
                                'searchProperty' => 'obraSearch',
                                'perPageProperty' => 'obrasPerPage',
                                'statusProperty' => 'obrasStatus',
                                'saveMethod' => 'saveObra',
                                'editMethod' => 'editObra',
                                'singular' => 'obra',
                                'label' => $obraId !== null
                                    ? 'Nombre de la obra'
                                    : 'Nueva obra',
                                'submit' => $obraId !== null
                                    ? 'Guardar cambios'
                                    : 'Registrar obra',
                                'canView' => auth()->user()->can(
                                    'viewAny',
                                    \App\Models\Obra::class
                                ),
                                'canCreate' => auth()->user()->can(
                                    'create',
                                    \App\Models\Obra::class
                                ),
                            ],
                            [
                                'key' => 'departamentos',
                                'title' => 'Departamentos',
                                'description' => 'Departamentos utilizados en historiales laborales.',
                                'items' => $departamentosCatalogo,
                                'count' => $departamentosCount,
                                'input' => 'departamentoNombre',
                                'editing' => $departamentoId !== null,
                                'show' => $showDepartamentos,
                                'searchProperty' => 'departamentoSearch',
                                'perPageProperty' => 'departamentosPerPage',
                                'statusProperty' => 'departamentosStatus',
                                'saveMethod' => 'saveDepartamento',
                                'editMethod' => 'editDepartamento',
                                'singular' => 'departamento',
                                'label' => $departamentoId !== null
                                    ? 'Nombre del departamento'
                                    : 'Nuevo departamento',
                                'submit' => $departamentoId !== null
                                    ? 'Guardar cambios'
                                    : 'Registrar departamento',
                                'canView' => auth()->user()->can(
                                    'viewAny',
                                    \App\Models\Departamento::class
                                ),
                                'canCreate' => auth()->user()->can(
                                    'create',
                                    \App\Models\Departamento::class
                                ),
                            ],
                            [
                                'key' => 'puestos',
                                'title' => 'Puestos',
                                'description' => 'Puestos disponibles para asignaciones laborales.',
                                'items' => $puestosCatalogo,
                                'count' => $puestosCount,
                                'input' => 'puestoNombre',
                                'editing' => $puestoId !== null,
                                'show' => $showPuestos,
                                'searchProperty' => 'puestoSearch',
                                'perPageProperty' => 'puestosPerPage',
                                'statusProperty' => 'puestosStatus',
                                'saveMethod' => 'savePuesto',
                                'editMethod' => 'editPuesto',
                                'singular' => 'puesto',
                                'label' => $puestoId !== null
                                    ? 'Nombre del puesto'
                                    : 'Nuevo puesto',
                                'submit' => $puestoId !== null
                                    ? 'Guardar cambios'
                                    : 'Registrar puesto',
                                'canView' => auth()->user()->can(
                                    'viewAny',
                                    \App\Models\Puesto::class
                                ),
                                'canCreate' => auth()->user()->can(
                                    'create',
                                    \App\Models\Puesto::class
                                ),
                            ],
                        ];
                    @endphp

                    <div class="grid w-full grid-cols-1 gap-6">

                        @foreach ($catalogCards as $catalog)

                            @if (
                                $catalog['canView']
                                || $catalog['canCreate']
                                || $catalog['editing']
                            )

                                <article class="w-full min-w-0 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">

                                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">

                                        <div class="min-w-0">

                                            <p class="text-xs font-bold uppercase tracking-[0.2em] text-red-800">
                                                {{ $catalog['title'] }}
                                            </p>

                                            <h2 class="mt-2 text-2xl font-black text-slate-950">
                                                {{ $catalog['title'] }}
                                            </h2>

                                            <p class="mt-2 text-sm leading-6 text-slate-500">
                                                {{ $catalog['description'] }}
                                            </p>

                                        </div>

                                        @if ($catalog['canView'])
                                            <span class="shrink-0 rounded-full bg-red-50 px-3 py-1.5 text-xs font-bold text-red-900">
                                                {{ $catalog['count'] }} registros
                                            </span>
                                        @endif

                                    </div>

                                    @if ($catalog['canCreate'] || $catalog['editing'])

                                        <div class="mt-6 grid grid-cols-1 items-end gap-4 md:grid-cols-[minmax(0,1fr)_auto]">

                                            <label class="block min-w-0">

                                                <span class="text-sm font-semibold text-slate-700">
                                                    {{ $catalog['label'] }}
                                                </span>

                                                <input
                                                    wire:model="{{ $catalog['input'] }}"
                                                    maxlength="255"
                                                    class="form-input mt-2 w-full min-w-0"
                                                >

                                                @error($catalog['input'])
                                                    <span class="field-error">
                                                        {{ $message }}
                                                    </span>
                                                @enderror

                                            </label>

                                            <button
                                                type="button"
                                                wire:click="{{ $catalog['saveMethod'] }}"
                                                wire:loading.attr="disabled"
                                                class="w-full rounded-xl bg-red-900 px-5 py-3 text-sm font-semibold text-white hover:bg-red-800 disabled:opacity-60 md:w-auto"
                                            >
                                                {{ $catalog['submit'] }}
                                            </button>

                                        </div>

                                    @endif

                                    @if ($catalog['canView'])

                                        <div class="mt-6 border-t border-slate-100 pt-5">

                                            <button
                                                type="button"
                                                wire:click="toggleCatalogAdmin('{{ $catalog['key'] }}')"
                                                class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-red-50 hover:text-red-900"
                                            >
                                                {{ $catalog['show']
                                                    ? 'Ocultar existentes'
                                                    : 'Administrar existentes' }}
                                            </button>

                                            @if ($catalog['show'])

                                                <div class="mt-5 space-y-4">

                                                    <div class="grid grid-cols-1 gap-3 md:grid-cols-[minmax(160px,0.2fr)_minmax(0,1fr)_140px]">
                                                        <select
                                                            wire:model.live="{{ $catalog['statusProperty'] }}"
                                                            class="form-input w-full min-w-0"
                                                            aria-label="Filtrar por estado"
                                                        >
                                                            <option value="activos">Activos</option>
                                                            <option value="inactivos">Inactivos</option>
                                                            <option value="todos">Todos</option>
                                                        </select>

                                                        <input
                                                            wire:model.live.debounce.350ms="{{ $catalog['searchProperty'] }}"
                                                            type="search"
                                                            placeholder="Buscar {{ $catalog['singular'] }}..."
                                                            class="form-input w-full min-w-0"
                                                        >

                                                        <select
                                                            wire:model.live="{{ $catalog['perPageProperty'] }}"
                                                            class="form-input w-full min-w-0"
                                                            aria-label="Registros por página"
                                                        >
                                                            <option value="10">10</option>
                                                            <option value="25">25</option>
                                                            <option value="50">50</option>
                                                            <option value="100">100</option>
                                                        </select>
                                                    </div>

                                                    <div class="overflow-x-auto rounded-2xl border border-slate-200">

                                                        <table class="w-full min-w-[900px] text-left text-sm">

                                                            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                                                                <tr>
                                                                    <th class="p-4">#</th>
                                                                    <th class="p-4">Nombre</th>
                                                                    <th class="whitespace-nowrap p-4">Trabajadores</th>
                                                                    <th class="whitespace-nowrap p-4">Estado</th>
                                                                    <th class="whitespace-nowrap p-4">Acciones</th>
                                                                </tr>
                                                            </thead>

                                                            <tbody>

                                                                @forelse ($catalog['items'] as $index => $item)

                                                                    <tr class="border-t border-slate-100">

                                                                        <td class="p-4 text-slate-500">
                                                                            {{ $catalog['items']->firstItem() + $index }}
                                                                        </td>

                                                                        <td class="p-4 font-semibold text-slate-900">
                                                                            {{ $item->nombre }}
                                                                        </td>

                                                                        <td class="whitespace-nowrap p-4 text-slate-600">
                                                                            {{ $item->trabajadores_count }} trabajadores
                                                                        </td>

                                                                        <td class="whitespace-nowrap p-4">
                                                                            <span class="rounded-full px-3 py-1 text-xs font-bold {{ $item->activo ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                                                                {{ $item->activo ? 'Activo' : 'Inactivo' }}
                                                                            </span>
                                                                        </td>

                                                                        <td class="p-4">

                                                                            <div class="flex flex-wrap items-center gap-x-4 gap-y-2 xl:flex-nowrap">
                                                                                @if (auth()->user()->can('viewAny', \App\Models\Trabajador::class) && auth()->user()->can('viewAny', \App\Models\HistorialTrabajador::class))
                                                                                    <button
                                                                                        type="button"
                                                                                        wire:click="showCatalogWorkers('{{ $catalog['key'] }}', {{ $item->id }})"
                                                                                        class="font-semibold text-slate-700 hover:text-red-900"
                                                                                    >
                                                                                        Ver trabajadores
                                                                                    </button>
                                                                                @endif

                                                                                @can('update', $item)
                                                                                    <button
                                                                                        type="button"
                                                                                        wire:click="{{ $catalog['editMethod'] }}({{ $item->id }})"
                                                                                        class="font-semibold text-red-800"
                                                                                    >
                                                                                        Editar
                                                                                    </button>
                                                                                @endcan

                                                                                @if ($item->activo)
                                                                                    @php
                                                                                        $hasCatalogRelations = $item->historiales_count > 0
                                                                                            || $item->vacantes_count > 0
                                                                                            || ($catalog['key'] === 'obras' && $item->equipos_electronicos_count > 0);
                                                                                    @endphp

                                                                                    @if ($hasCatalogRelations)
                                                                                        @can('update', $item)
                                                                                            <button
                                                                                                type="button"
                                                                                                wire:click="deactivateCatalog('{{ $catalog['key'] }}', {{ $item->id }})"
                                                                                                wire:confirm="¿Desactivar '{{ $item->nombre }}'? Sus relaciones históricas se conservarán."
                                                                                                class="font-semibold text-amber-700 hover:text-amber-900"
                                                                                            >
                                                                                                Desactivar
                                                                                            </button>
                                                                                        @endcan
                                                                                    @else
                                                                                        @can('delete', $item)
                                                                                            <button
                                                                                                type="button"
                                                                                                wire:click="deleteCatalog('{{ $catalog['key'] }}', {{ $item->id }})"
                                                                                                wire:confirm="¿Eliminar '{{ $item->nombre }}'? Esta acción no se puede deshacer."
                                                                                                class="font-semibold text-red-700 hover:text-red-900"
                                                                                            >
                                                                                                Eliminar
                                                                                            </button>
                                                                                        @endcan
                                                                                    @endif
                                                                                @else
                                                                                    @can('update', $item)
                                                                                        <button
                                                                                            type="button"
                                                                                            wire:click="reactivateCatalog('{{ $catalog['key'] }}', {{ $item->id }})"
                                                                                            class="font-semibold text-emerald-700 hover:text-emerald-900"
                                                                                        >
                                                                                            Reactivar
                                                                                        </button>
                                                                                    @endcan
                                                                                @endif
                                                                            </div>

                                                                        </td>

                                                                    </tr>

                                                                @empty

                                                                    <tr>
                                                                        <td
                                                                            colspan="5"
                                                                            class="p-10 text-center text-slate-500"
                                                                        >
                                                                            No hay registros.
                                                                        </td>
                                                                    </tr>

                                                                @endforelse

                                                            </tbody>

                                                        </table>

                                                    </div>

                                                    @if ($catalog['items']->hasPages())
                                                        {{ $catalog['items']->links() }}
                                                    @endif

                                                </div>

                                                @if ($catalogWorkersOpen && $catalogWorkers && $catalogWorkersType === $catalog['key'])
                                                    <div
                                                        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4"
                                                        role="dialog"
                                                        aria-modal="true"
                                                        aria-labelledby="catalog-workers-title"
                                                    >
                                                        <div class="max-h-[92vh] w-full max-w-7xl overflow-hidden rounded-3xl bg-white shadow-2xl">
                                                            <div class="flex items-start justify-between gap-4 border-b border-slate-200 bg-slate-50 px-6 py-5">
                                                                <div>
                                                                    <p class="text-xs font-bold uppercase tracking-[0.2em] text-red-800">
                                                                        Historial relacionado
                                                                    </p>
                                                                    <h2 id="catalog-workers-title" class="mt-1 text-2xl font-black text-slate-950">
                                                                        Trabajadores de {{ $catalogWorkersCatalog?->nombre }}
                                                                    </h2>
                                                                </div>
                                                                <button
                                                                    type="button"
                                                                    wire:click="closeCatalogWorkers"
                                                                    aria-label="Cerrar"
                                                                    class="rounded-xl border border-slate-300 px-3 py-2 text-sm font-bold text-slate-700 hover:bg-white"
                                                                >
                                                                    Cerrar
                                                                </button>
                                                            </div>

                                                            <div class="space-y-4 overflow-y-auto p-6">
                                                                <div class="grid gap-3 md:grid-cols-[1fr_auto]">
                                                                    <input
                                                                        wire:model.live.debounce.350ms="catalogWorkersSearch"
                                                                        type="search"
                                                                        placeholder="Buscar por NT, nombre, apellidos o CURP..."
                                                                        class="form-input w-full"
                                                                    >
                                                                    <select wire:model.live="catalogWorkersStatus" class="form-input">
                                                                        <option value="vigentes">Vigentes</option>
                                                                        <option value="proximos">Próximos</option>
                                                                        <option value="inactivos">Vencidos / Inactivos</option>
                                                                        <option value="todos">Todos</option>
                                                                    </select>
                                                                </div>

                                                                <div class="overflow-x-auto rounded-2xl border border-slate-200">
                                                                    <table class="w-full min-w-[1100px] text-left text-sm">
                                                                        <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                                                                            <tr>
                                                                                <th class="p-3">NT / Trabajador</th>
                                                                                <th class="p-3">CURP</th>
                                                                                <th class="p-3">Gerencia</th>
                                                                                <th class="p-3">Departamento</th>
                                                                                <th class="p-3">Puesto</th>
                                                                                <th class="p-3">Obra</th>
                                                                                <th class="p-3">Periodo</th>
                                                                                <th class="p-3">Vigencia</th>
                                                                                <th class="p-3">Expediente</th>
                                                                            </tr>
                                                                        </thead>
                                                                        <tbody>
                                                                            @forelse ($catalogWorkers as $historial)
                                                                                <tr wire:key="catalog-worker-{{ $historial->id }}" class="border-t border-slate-100">
                                                                                    <td class="p-3">
                                                                                        <p class="font-bold text-slate-900">{{ $historial->trabajador->nt }}</p>
                                                                                        <p class="text-slate-600">
                                                                                            {{ trim($historial->trabajador->nombre.' '.$historial->trabajador->apellido_paterno.' '.$historial->trabajador->apellido_materno) }}
                                                                                        </p>
                                                                                    </td>
                                                                                    <td class="p-3">{{ $historial->trabajador->curp }}</td>
                                                                                    <td class="p-3">{{ $historial->gerenciaTrabajador?->nombre ?? $historial->gerencia?->nombre ?? '—' }}</td>
                                                                                    <td class="p-3">{{ $historial->departamento->nombre }}</td>
                                                                                    <td class="p-3">{{ $historial->puesto->nombre }}</td>
                                                                                    <td class="p-3">{{ $historial->obra->nombre }}</td>
                                                                                    <td class="p-3 whitespace-nowrap">
                                                                                        {{ $historial->fecha_inicio->format('d/m/Y') }}
                                                                                        — {{ $historial->fecha_fin?->format('d/m/Y') ?? 'Sin fecha de fin' }}
                                                                                    </td>
                                                                                    <td class="p-3">
                                                                                        @php
                                                                                            $statusClasses = match ($historial->estado_vigencia) {
                                                                                                'Activo' => 'bg-emerald-50 text-emerald-700',
                                                                                                'Próximo' => 'bg-amber-50 text-amber-800',
                                                                                                'Vencido' => 'bg-red-50 text-red-800',
                                                                                                default => 'bg-slate-100 text-slate-600',
                                                                                            };
                                                                                        @endphp
                                                                                        <span class="rounded-full px-2.5 py-1 text-xs font-bold {{ $statusClasses }}">
                                                                                            {{ $historial->estado_vigencia }}
                                                                                        </span>
                                                                                    </td>
                                                                                    <td class="p-3">
                                                                                        <a
                                                                                            href="{{ route('trabajadores.expediente', $historial->trabajador) }}"
                                                                                            class="font-semibold text-red-900 hover:text-red-700"
                                                                                        >
                                                                                            Abrir expediente
                                                                                        </a>
                                                                                    </td>
                                                                                </tr>
                                                                            @empty
                                                                                <tr>
                                                                                    <td colspan="9" class="p-10 text-center text-slate-500">
                                                                                        No hay trabajadores para este filtro.
                                                                                    </td>
                                                                                </tr>
                                                                            @endforelse
                                                                        </tbody>
                                                                    </table>
                                                                </div>

                                                                @if ($catalogWorkers->hasPages())
                                                                    <div>{{ $catalogWorkers->links() }}</div>
                                                                @endif
                                                            </div>
                                                        </div>
                                                    </div>
                                                @endif

                                            @endif

                                        </div>

                                    @endif

                                </article>

                            @endif

                        @endforeach

                    </div>

                @endif

            </main>

        </section>

    </div>

</div>