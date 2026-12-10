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