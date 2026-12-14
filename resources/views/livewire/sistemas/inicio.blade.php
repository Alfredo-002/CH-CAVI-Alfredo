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

        <div class="absolute left-[40%] top-[20%] h-80 w-80 rotate-45 border border-slate-200/60"></div>
    </div>


    {{-- Estructura principal --}}
    <div class="relative flex min-h-screen">

        {{-- ===================================================== --}}
        {{-- SIDEBAR                                               --}}
        {{-- ===================================================== --}}

        <aside
            class="flex w-72 shrink-0 flex-col
                   border-r border-slate-200/80
                   bg-white/95
                   shadow-xl shadow-slate-900/5
                   backdrop-blur-xl"
        >

            {{-- Logo / identidad --}}
            <div class="border-b border-slate-100 px-7 py-8">

                <div class="flex items-center gap-4">

                    <div
                        class="flex h-14 w-14 items-center justify-center
                               rounded-2xl bg-red-900
                               text-xl font-black text-white
                               shadow-lg shadow-red-900/20"
                    >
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


                {{-- Gerencia --}}
                <div class="mt-8">

                    <p class="text-xs font-semibold uppercase tracking-[0.25em] text-slate-400">
                        Gerencia
                    </p>

                    <h2 class="mt-1 text-2xl font-black tracking-tight text-slate-950">
                        {{ auth()->user()->gerencia?->nombre ?? 'Sin gerencia' }}
                    </h2>

                    <div class="mt-3 h-1 w-12 rounded-full bg-red-800"></div>

                </div>

            </div>


            {{-- ================================================= --}}
            {{-- NAVEGACIÓN                                        --}}
            {{-- ================================================= --}}

            <nav class="flex-1 space-y-1.5 px-4 py-6">

                {{-- Inicio --}}
                <button
                    type="button"
                    wire:click="openSection('inicio')"
                    class="{{ $section === 'inicio'
                        ? 'flex w-full items-center gap-3 rounded-xl bg-red-900 px-4 py-3 text-left text-sm font-semibold text-white shadow-md shadow-red-900/15'
                        : 'group flex w-full items-center gap-3 rounded-xl px-4 py-3 text-left text-sm font-medium text-slate-600 transition hover:bg-red-50 hover:text-red-900' }}"
                >
                    <span
                        class="flex h-8 w-8 items-center justify-center rounded-lg
                        {{ $section === 'inicio' ? 'bg-white/10' : 'bg-slate-100' }}"
                    >
                        <svg
                            class="h-5 w-5"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                            aria-hidden="true"
                        >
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


                {{-- Nuevo equipo --}}
                @can('create', App\Models\EquipoElectronico::class)

                    <button
                        type="button"
                        wire:click="openSection('nuevo-equipo')"
                        class="{{ $section === 'nuevo-equipo'
                            ? 'flex w-full items-center gap-3 rounded-xl bg-red-900 px-4 py-3 text-left text-sm font-semibold text-white shadow-md shadow-red-900/15'
                            : 'group flex w-full items-center gap-3 rounded-xl px-4 py-3 text-left text-sm font-medium text-slate-600 transition hover:bg-red-50 hover:text-red-900' }}"
                    >

                        <span
                            class="flex h-8 w-8 items-center justify-center rounded-lg
                            {{ $section === 'nuevo-equipo' ? 'bg-white/10' : 'bg-slate-100' }}"
                        >
                            <svg
                                class="h-4 w-4"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                                aria-hidden="true"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-width="1.8"
                                    d="M12 5v14M5 12h14"
                                />
                            </svg>
                        </span>

                        Nuevo equipo

                    </button>

                @endcan


                {{-- Asignar equipo --}}
                @can('create', App\Models\EquipoAsignado::class)

                    <button
                        type="button"
                        wire:click="openSection('asignar-equipo')"
                        class="{{ $section === 'asignar-equipo'
                            ? 'flex w-full items-center gap-3 rounded-xl bg-red-900 px-4 py-3 text-left text-sm font-semibold text-white shadow-md shadow-red-900/15'
                            : 'group flex w-full items-center gap-3 rounded-xl px-4 py-3 text-left text-sm font-medium text-slate-600 transition hover:bg-red-50 hover:text-red-900' }}"
                    >

                        <span
                            class="flex h-8 w-8 items-center justify-center rounded-lg
                            {{ $section === 'asignar-equipo' ? 'bg-white/10' : 'bg-slate-100' }}"
                        >
                            <svg
                                class="h-4 w-4"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                                aria-hidden="true"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="1.8"
                                    d="M16 7a4 4 0 11-8 0 4 4 0 018 0ZM5 21a7 7 0 0114 0M19 8v6M22 11h-6"
                                />
                            </svg>
                        </span>

                        Asignar equipo

                    </button>

                @endcan


                {{-- Registro de fallas --}}
                @can('viewAny', App\Models\FallaEquipoElectronico::class)

                    <button
                        type="button"
                        wire:click="openSection('fallas')"
                        class="{{ $section === 'fallas'
                            ? 'flex w-full items-center gap-3 rounded-xl bg-red-900 px-4 py-3 text-left text-sm font-semibold text-white shadow-md shadow-red-900/15'
                            : 'group flex w-full items-center gap-3 rounded-xl px-4 py-3 text-left text-sm font-medium text-slate-600 transition hover:bg-red-50 hover:text-red-900' }}"
                    >

                        <span
                            class="flex h-8 w-8 items-center justify-center rounded-lg
                            {{ $section === 'fallas' ? 'bg-white/10' : 'bg-slate-100' }}"
                        >
                            <svg
                                class="h-4 w-4"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                                aria-hidden="true"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="1.8"
                                    d="M12 9v4m0 4h.01M10.3 3.6L2.6 17a2 2 0 001.7 3h15.4a2 2 0 001.7-3L13.7 3.6a2 2 0 00-3.4 0Z"
                                />
                            </svg>
                        </span>

                        Registro de fallas

                    </button>

                @endcan


                {{-- Robo / extravío --}}
                @can('viewAny', App\Models\IncidenciaEquipoElectronico::class)

                    <button
                        type="button"
                        wire:click="openSection('robo-extravio')"
                        class="{{ $section === 'robo-extravio'
                            ? 'flex w-full items-center gap-3 rounded-xl bg-red-900 px-4 py-3 text-left text-sm font-semibold text-white shadow-md shadow-red-900/15'
                            : 'group flex w-full items-center gap-3 rounded-xl px-4 py-3 text-left text-sm font-medium text-slate-600 transition hover:bg-red-50 hover:text-red-900' }}"
                    >
                        <span
                            class="flex h-8 w-8 items-center justify-center rounded-lg
                            {{ $section === 'robo-extravio' ? 'bg-white/10' : 'bg-slate-100' }}"
                        >
                            <svg
                                class="h-4 w-4"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                                aria-hidden="true"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="1.8"
                                    d="M12 9v4m0 4h.01M10.3 3.6 2.6 17a2 2 0 0 0 1.7 3h15.4a2 2 0 0 0 1.7-3L13.7 3.6a2 2 0 0 0-3.4 0Z"
                                />
                            </svg>
                        </span>
                        Robo / extravío
                    </button>

                @endcan


                {{-- Dispositivos por usuario --}}
                @can('viewAny', App\Models\EquipoAsignado::class)

                    <button
                        type="button"
                        wire:click="openSection('dispositivos-usuario')"
                        class="{{ $section === 'dispositivos-usuario'
                            ? 'flex w-full items-center gap-3 rounded-xl bg-red-900 px-4 py-3 text-left text-sm font-semibold text-white shadow-md shadow-red-900/15'
                            : 'group flex w-full items-center gap-3 rounded-xl px-4 py-3 text-left text-sm font-medium text-slate-600 transition hover:bg-red-50 hover:text-red-900' }}"
                    >

                        <span
                            class="flex h-8 w-8 items-center justify-center rounded-lg
                            {{ $section === 'dispositivos-usuario' ? 'bg-white/10' : 'bg-slate-100' }}"
                        >
                            <svg
                                class="h-4 w-4"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                                aria-hidden="true"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="1.8"
                                    d="M4 5h16v11H4V5Zm5 15h6M12 16v4"
                                />
                            </svg>
                        </span>

                        Dispositivos por usuario

                    </button>

                @endcan


                <div class="my-4 border-t border-slate-100"></div>

                @if (auth()->user()->canManagePermissions())
                    <a href="{{ route('admin.usuarios') }}"
                        class="flex w-full items-center gap-3 rounded-xl px-4 py-3 text-left text-sm font-medium text-slate-600 transition hover:bg-red-50 hover:text-red-900">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-red-50 text-red-800">A</span>
                        Administración
                    </a>
                @endif


                @can('viewAny', App\Models\EquipoElectronico::class)
                    <button
                        type="button"
                        wire:click="openSection('reportes')"
                        class="{{ $section === 'reportes'
                            ? 'flex w-full items-center gap-3 rounded-xl bg-red-900 px-4 py-3 text-left text-sm font-semibold text-white shadow-md shadow-red-900/15'
                            : 'group flex w-full items-center gap-3 rounded-xl px-4 py-3 text-left text-sm font-medium text-slate-600 transition hover:bg-red-50 hover:text-red-900' }}"
                    >
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg {{ $section === 'reportes' ? 'bg-white/10' : 'bg-slate-100' }}">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-width="1.8" d="M4 19V9m5 10V5m5 14v-7m5 7V3" />
                            </svg>
                        </span>
                        Reportes
                    </button>
                @endcan


                {{-- Inventario --}}
                @can('viewAny', App\Models\EquipoElectronico::class)

                    <button
                        type="button"
                        wire:click="openSection('inventario')"
                        class="{{ $section === 'inventario'
                            ? 'flex w-full items-center gap-3 rounded-xl bg-red-900 px-4 py-3 text-left text-sm font-semibold text-white shadow-md shadow-red-900/15'
                            : 'group flex w-full items-center gap-3 rounded-xl px-4 py-3 text-left text-sm font-medium text-slate-600 transition hover:bg-red-50 hover:text-red-900' }}"
                    >

                        <span
                            class="flex h-8 w-8 items-center justify-center rounded-lg
                            {{ $section === 'inventario' ? 'bg-white/10' : 'bg-slate-100' }}"
                        >
                            <svg
                                class="h-4 w-4"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                                aria-hidden="true"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="1.8"
                                    d="M4 7h16M5 7l1 13h12l1-13M9 11v5m6-5v5M9 4h6l1 3H8l1-3Z"
                                />
                            </svg>
                        </span>

                        Inventario

                    </button>

                @endcan

                {{-- Historial de fallas --}}
                @can('viewAny', App\Models\FallaEquipoElectronico::class)

                    <button
                        type="button"
                        wire:click="openSection('historial-fallas')"
                        class="{{ $section === 'historial-fallas'
                            ? 'flex w-full items-center gap-3 rounded-xl bg-red-900 px-4 py-3 text-left text-sm font-semibold text-white shadow-md shadow-red-900/15'
                            : 'group flex w-full items-center gap-3 rounded-xl px-4 py-3 text-left text-sm font-medium text-slate-600 transition hover:bg-red-50 hover:text-red-900' }}"
                    >

                        <span
                            class="flex h-8 w-8 items-center justify-center rounded-lg
                            {{ $section === 'historial-fallas' ? 'bg-white/10' : 'bg-slate-100' }}"
                        >
                            <svg
                                class="h-4 w-4"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                                aria-hidden="true"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="1.8"
                                    d="M9 12h6m-6 4h6m-6-8h6M5 5h14a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2Z"
                                />
                            </svg>
                        </span>

                        Historial de fallas

                    </button>

                @endcan

            </nav>


            {{-- Usuario / cerrar sesión --}}
            <div class="border-t border-slate-100 p-4">

                <div class="rounded-2xl bg-slate-50 p-4">

                    <div class="flex items-center gap-3">

                        <div
                            class="flex h-10 w-10 shrink-0 items-center justify-center
                                   rounded-full bg-red-900 font-bold text-white"
                        >
                            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                        </div>

                        <div class="min-w-0 flex-1">

                            <p class="truncate text-sm font-semibold text-slate-900">
                                {{ auth()->user()->name }}
                            </p>

                            <p class="truncate text-xs text-slate-500">
                                {{ auth()->user()->gerencia?->nombre ?? 'Sin gerencia' }}
                            </p>

                        </div>

                    </div>


                    <form
                        method="POST"
                        action="{{ route('logout') }}"
                        class="mt-4"
                    >
                        @csrf

                        <button
                            type="submit"
                            class="w-full rounded-lg border border-red-100
                                   bg-red-50 px-3 py-2 text-sm font-semibold
                                   text-red-800 transition
                                   hover:bg-red-100 hover:text-red-950"
                        >
                            Cerrar sesión
                        </button>

                    </form>

                </div>

            </div>

        </aside>


        {{-- ===================================================== --}}
        {{-- CONTENIDO PRINCIPAL                                   --}}
        {{-- ===================================================== --}}

        <section class="relative min-w-0 flex-1">

            {{-- Cabecera --}}
            <header
                class="border-b border-slate-200/80 bg-white/80
                       px-10 py-5 backdrop-blur-xl"
            >

                <div class="flex items-center justify-between gap-5">

                    <div>

                        <p
                            class="text-xs font-bold uppercase
                                   tracking-[0.23em] text-red-800"
                        >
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
                            Gerencia ·
                            {{ auth()->user()->gerencia?->nombre ?? 'Sin gerencia' }}
                        </p>

                    </div>

                </div>

            </header>


            {{-- Contenido --}}
            <main class="px-10 py-8">

                {{-- Mensaje de éxito --}}
                @if (session()->has('success'))

                    <div
                        class="mb-6 flex items-center gap-3
                               rounded-2xl border border-emerald-200
                               bg-emerald-50 px-5 py-4
                               text-sm font-semibold text-emerald-800"
                    >
                        <span
                            class="flex h-8 w-8 items-center justify-center
                                   rounded-full bg-emerald-100"
                        >
                            ✓
                        </span>

                        {{ session('success') }}
                    </div>

                @endif


                {{-- Errores generales --}}
                @if ($errors->has('equipo'))

                    <div
                        class="mb-6 rounded-2xl border border-red-200
                               bg-red-50 px-5 py-4
                               text-sm font-semibold text-red-800"
                    >
                        {{ $errors->first('equipo') }}
                    </div>

                @endif


                @if ($errors->has('asignacion'))

                    <div
                        class="mb-6 rounded-2xl border border-red-200
                               bg-red-50 px-5 py-4
                               text-sm font-semibold text-red-800"
                    >
                        {{ $errors->first('asignacion') }}
                    </div>

                @endif


                {{-- ================================================= --}}
                {{-- INICIO                                            --}}
                {{-- ================================================= --}}

                @if ($section === 'reportes')
                    <livewire:reportes.generador />
                @endif

                @if ($section === 'inicio')

                    <section class="mb-8">

                        <div
                            class="inline-flex items-center gap-2 rounded-full
                                   border border-red-100 bg-red-50 px-3 py-1"
                        >
                            <span class="h-2 w-2 rounded-full bg-red-800"></span>

                            <span
                                class="text-xs font-bold uppercase
                                       tracking-[0.16em] text-red-800"
                            >
                                Panel de Sistemas
                            </span>
                        </div>

                        <h1
                            class="mt-4 text-4xl font-black
                                   tracking-tight text-slate-950"
                        >
                            Bienvenido,
                            <span class="text-red-900">
                                {{ auth()->user()->name }}
                            </span>
                        </h1>

                        <p
                            class="mt-3 max-w-2xl text-base
                                   leading-6 text-slate-500"
                        >
                            Gestiona el inventario tecnológico,
                            las asignaciones de equipos y el registro
                            de incidencias desde un solo lugar.
                        </p>

                    </section>


                    {{-- Métricas --}}
                    <div class="mb-8 grid grid-cols-4 gap-4">

                        <article
                            class="rounded-2xl border border-slate-200
                                   bg-white p-5 shadow-sm"
                        >
                            <p class="text-sm font-medium text-slate-500">
                                Equipos registrados
                            </p>

                            <p class="mt-3 text-3xl font-black text-slate-950">
                                {{ number_format($totalEquipos) }}
                            </p>

                            <div class="mt-4 h-1 w-10 rounded-full bg-red-800"></div>
                        </article>


                        <article
                            class="rounded-2xl border border-slate-200
                                   bg-white p-5 shadow-sm"
                        >
                            <p class="text-sm font-medium text-slate-500">
                                Equipos asignados
                            </p>

                            <p class="mt-3 text-3xl font-black text-slate-950">
                                {{ number_format($equiposAsignados) }}
                            </p>

                            <div class="mt-4 h-1 w-10 rounded-full bg-amber-500"></div>
                        </article>


                        <article
                            class="rounded-2xl border border-slate-200
                                   bg-white p-5 shadow-sm"
                        >
                            <p class="text-sm font-medium text-slate-500">
                                Equipos disponibles
                            </p>

                            <p class="mt-3 text-3xl font-black text-slate-950">
                                {{ number_format($equiposDisponibles) }}
                            </p>

                            <div class="mt-4 h-1 w-10 rounded-full bg-emerald-500"></div>
                        </article>


                        <article
                            class="rounded-2xl border border-slate-200
                                   bg-white p-5 shadow-sm"
                        >
                            <p class="text-sm font-medium text-slate-500">
                                Fallas registradas
                            </p>

                            <p class="mt-3 text-3xl font-black text-slate-950">
                                {{ number_format($totalFallas) }}
                            </p>

                            <div class="mt-4 h-1 w-10 rounded-full bg-rose-500"></div>
                        </article>

                    </div>


                    {{-- Accesos rápidos --}}
                    <div class="grid grid-cols-3 gap-5">

                        @can('create', App\Models\EquipoElectronico::class)

                            <button
                                type="button"
                                wire:click="openSection('nuevo-equipo')"
                                class="rounded-2xl border border-slate-200
                                       bg-white p-6 text-left shadow-sm
                                       transition
                                       hover:border-red-200 hover:shadow-lg"
                            >
                                <span class="text-xs font-bold uppercase tracking-wider text-red-800">
                                    Registro
                                </span>

                                <h2 class="mt-2 text-xl font-bold text-slate-950">
                                    Nuevo equipo
                                </h2>

                                <p class="mt-2 text-sm text-slate-500">
                                    Añade un nuevo dispositivo al inventario.
                                </p>
                            </button>

                        @endcan


                        @can('create', App\Models\EquipoAsignado::class)

                            <button
                                type="button"
                                wire:click="openSection('asignar-equipo')"
                                class="rounded-2xl border border-slate-200
                                       bg-white p-6 text-left shadow-sm
                                       transition
                                       hover:border-red-200 hover:shadow-lg"
                            >
                                <span class="text-xs font-bold uppercase tracking-wider text-red-800">
                                    Asignaciones
                                </span>

                                <h2 class="mt-2 text-xl font-bold text-slate-950">
                                    Asignar equipo
                                </h2>

                                <p class="mt-2 text-sm text-slate-500">
                                    Asocia un dispositivo disponible con un trabajador.
                                </p>
                            </button>

                        @endcan


                        @can('create', App\Models\FallaEquipoElectronico::class)

                            <button
                                type="button"
                                wire:click="openSection('fallas')"
                                class="rounded-2xl border border-slate-200
                                       bg-white p-6 text-left shadow-sm
                                       transition
                                       hover:border-red-200 hover:shadow-lg"
                            >
                                <span class="text-xs font-bold uppercase tracking-wider text-red-800">
                                    Incidencias
                                </span>

                                <h2 class="mt-2 text-xl font-bold text-slate-950">
                                    Registrar falla
                                </h2>

                                <p class="mt-2 text-sm text-slate-500">
                                    Registra una incidencia relacionada con un equipo.
                                </p>
                            </button>

                        @endcan

                    </div>

                @endif


                {{-- ================================================= --}}
                {{-- NUEVO EQUIPO                                      --}}
                {{-- ================================================= --}}

                @if ($section === 'nuevo-equipo')

                    <section>

                        <div class="mb-7">

                            <p
                                class="text-xs font-bold uppercase
                                       tracking-[0.2em] text-red-800"
                            >
                                Inventario
                            </p>

                            <h1 class="mt-2 text-3xl font-black text-slate-950">
                                {{ $equipoId ? 'Editar equipo' : 'Nuevo equipo' }}
                            </h1>

                            <p class="mt-2 text-sm text-slate-500">
                                Registra la información técnica y administrativa del dispositivo.
                            </p>

                        </div>


                        <form
                            wire:submit="{{ $equipoId ? 'updateEquipo' : 'saveEquipo' }}"
                            class="space-y-5"
                        >
                            <section class="rounded-2xl border border-slate-200 bg-slate-50/50 p-5 sm:p-6">
                                <div>
                                    <h2 class="text-lg font-black text-slate-950">Identificación del equipo</h2>
                                    <p class="mt-1 text-sm text-slate-500">Datos para identificar y ubicar el dispositivo.</p>
                                </div>

                                <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                    <label class="block text-sm font-semibold text-slate-700">
                                        Obra
                                        <select wire:model="obra_id" class="form-input mt-2 w-full">
                                            <option value="">Selecciona</option>
                                            @foreach ($obras as $obra)
                                                <option value="{{ $obra->id }}">{{ $obra->nombre }}</option>
                                            @endforeach
                                        </select>
                                        @error('obra_id')<span class="field-error">{{ $message }}</span>@enderror
                                    </label>

                                    <label class="block text-sm font-semibold text-slate-700">
                                        Activo / inactivo
                                        <select wire:model="act_ina" class="form-input mt-2 w-full">
                                            <option value="">Selecciona...</option>
                                            <option value="activo">Activo</option>
                                            <option value="inactivo">Inactivo</option>
                                        </select>
                                        @error('act_ina')<span class="field-error">{{ $message }}</span>@enderror
                                    </label>

                                    <label class="block text-sm font-semibold text-slate-700">
                                        Tipo de dispositivo
                                        <input type="text" wire:model="tipo_dispositivo" class="form-input mt-2 w-full">
                                        @error('tipo_dispositivo')<span class="field-error">{{ $message }}</span>@enderror
                                    </label>

                                    <label class="block text-sm font-semibold text-slate-700">
                                        Marca
                                        <input type="text" wire:model="marca" class="form-input mt-2 w-full">
                                        @error('marca')<span class="field-error">{{ $message }}</span>@enderror
                                    </label>

                                    <label class="block text-sm font-semibold text-slate-700">
                                        Modelo
                                        <input type="text" wire:model="modelo" class="form-input mt-2 w-full">
                                        @error('modelo')<span class="field-error">{{ $message }}</span>@enderror
                                    </label>

                                    <label class="block text-sm font-semibold text-slate-700">
                                        Número de serie
                                        <input type="text" wire:model="no_serie" class="form-input mt-2 w-full">
                                        @error('no_serie')<span class="field-error">{{ $message }}</span>@enderror
                                    </label>
                                </div>
                            </section>

                            <section class="rounded-2xl border border-slate-200 bg-slate-50/50 p-5 sm:p-6">
                                <div>
                                    <h2 class="text-lg font-black text-slate-950">Especificaciones técnicas</h2>
                                    <p class="mt-1 text-sm text-slate-500">Características del equipo.</p>
                                </div>

                                <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                    <label class="block text-sm font-semibold text-slate-700">
                                        Procesador
                                        <input type="text" wire:model="procesador" class="form-input mt-2 w-full">
                                        @error('procesador')<span class="field-error">{{ $message }}</span>@enderror
                                    </label>

                                    <label class="block text-sm font-semibold text-slate-700">
                                        RAM
                                        <input type="text" wire:model="ram" class="form-input mt-2 w-full">
                                        @error('ram')<span class="field-error">{{ $message }}</span>@enderror
                                    </label>

                                    <label class="block text-sm font-semibold text-slate-700">
                                        Disco duro
                                        <input type="text" wire:model="hd" class="form-input mt-2 w-full">
                                        @error('hd')<span class="field-error">{{ $message }}</span>@enderror
                                    </label>

                                    <label class="block text-sm font-semibold text-slate-700">
                                        Sistema operativo
                                        <input type="text" wire:model="os" class="form-input mt-2 w-full">
                                        @error('os')<span class="field-error">{{ $message }}</span>@enderror
                                    </label>

                                    <label class="block text-sm font-semibold text-slate-700">
                                        Color
                                        <input type="text" wire:model="color" class="form-input mt-2 w-full">
                                        @error('color')<span class="field-error">{{ $message }}</span>@enderror
                                    </label>
                                </div>
                            </section>

                            <section class="rounded-2xl border border-slate-200 bg-slate-50/50 p-5 sm:p-6">
                                <div>
                                    <h2 class="text-lg font-black text-slate-950">Información administrativa</h2>
                                    <p class="mt-1 text-sm text-slate-500">Datos de control y adquisición.</p>
                                </div>

                                <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                    <label class="block text-sm font-semibold text-slate-700">
                                        Fecha de alta
                                        <input type="date" wire:model="fecha_alta" class="form-input mt-2 w-full">
                                        @error('fecha_alta')<span class="field-error">{{ $message }}</span>@enderror
                                    </label>

                                    <label class="block text-sm font-semibold text-slate-700">
                                        Coste
                                        <input type="number" step="1" wire:model="costos" class="form-input mt-2 w-full">
                                        @error('costos')<span class="field-error">{{ $message }}</span>@enderror
                                    </label>

                                </div>
                            </section>

                            <section class="rounded-2xl border border-red-100 bg-white p-5 shadow-sm sm:p-6">
                                <div>
                                    <h2 class="text-lg font-black text-slate-950">Fotografía del equipo</h2>
                                    <p class="mt-1 text-sm text-slate-500">Agrega una imagen para identificar visualmente el dispositivo.</p>
                                </div>

                                <div class="mt-5 grid min-w-0 grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
                                    <label class="block min-w-0 text-sm font-semibold text-slate-700">
                                        {{ $equipoId ? 'Reemplazar fotografía' : 'Seleccionar fotografía' }}
                                        <input
                                            type="file"
                                            wire:model="foto"
                                            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                            class="form-input mt-2 w-full"
                                        >
                                        <span class="mt-2 block text-xs font-normal text-slate-500">
                                            JPG, JPEG, PNG o WEBP · Máximo 5 MB
                                        </span>
                                        @error('foto')<span class="field-error">{{ $message }}</span>@enderror
                                    </label>

                                    <div class="min-w-0 rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-4">
                                        @if ($equipoId && $fotoActualUrl)
                                            <div>
                                                <p class="mb-2 text-xs font-bold uppercase tracking-wide text-slate-600">Fotografía actual</p>
                                                <img
                                                    src="{{ $fotoActualUrl }}"
                                                    alt="Fotografía actual del equipo"
                                                    class="mx-auto aspect-square max-h-56 w-full rounded-xl border border-slate-200 bg-white object-contain"
                                                >
                                            </div>
                                        @elseif ($equipoId)
                                            <div class="flex min-h-48 items-center justify-center rounded-xl bg-white px-4 text-center text-sm text-slate-500">
                                                Sin fotografía actual.
                                            </div>
                                        @endif

                                        @if ($foto)
                                            <div class="{{ $equipoId && $fotoActualUrl ? 'mt-4 border-t border-slate-200 pt-4' : '' }}">
                                                <p class="mb-2 text-xs font-bold uppercase tracking-wide text-slate-600">
                                                    {{ $equipoId ? 'Vista previa del reemplazo' : 'Vista previa' }}
                                                </p>
                                                <img
                                                    src="{{ $foto->temporaryUrl() }}"
                                                    alt="Vista previa de la fotografía del equipo"
                                                    class="mx-auto aspect-square max-h-56 w-full rounded-xl border border-slate-200 bg-white object-contain"
                                                >
                                            </div>
                                        @elseif (! $equipoId)
                                            <div class="flex min-h-48 items-center justify-center rounded-xl bg-white px-4 text-center text-sm text-slate-400">
                                                La vista previa aparecerá aquí.
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </section>

                            <div class="flex flex-col-reverse gap-3 border-t border-slate-200 pt-5 sm:flex-row sm:justify-end">
                                <button
                                    type="button"
                                    wire:click="openSection('inventario')"
                                    class="w-full rounded-xl border border-slate-300 px-5 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50 sm:w-auto"
                                >
                                    Cancelar
                                </button>

                                <button
                                    type="submit"
                                    wire:loading.attr="disabled"
                                    class="w-full rounded-xl bg-red-900 px-6 py-3 text-sm font-semibold text-white shadow-lg shadow-red-900/20 hover:bg-red-800 disabled:opacity-60 sm:w-auto"
                                >
                                    {{ $equipoId ? 'Guardar cambios' : 'Registrar equipo' }}
                                </button>
                            </div>
                        </form>

                    </section>

                @endif


                {{-- ================================================= --}}
                {{-- ASIGNAR EQUIPO                                    --}}
                {{-- ================================================= --}}

                @if ($section === 'asignar-equipo')

                    <section>

                        <div class="mb-7">
                            <p
                                class="text-xs font-bold uppercase
                                       tracking-[0.2em] text-red-800"
                            >
                                Asignaciones
                            </p>

                            <h1 class="mt-2 text-3xl font-black text-slate-950">
                                Asignar equipo
                            </h1>

                            <p class="mt-2 text-sm text-slate-500">
                                Selecciona un dispositivo disponible y el trabajador responsable.
                            </p>
                        </div>


                        <form
                            wire:submit="saveAsignacion"
                            class="max-w-4xl rounded-3xl
                                   border border-slate-200
                                   bg-white p-7
                                   shadow-xl shadow-slate-900/5"
                        >

                            <div class="grid grid-cols-2 gap-5">

                                <label>
                                    <span class="text-sm font-semibold text-slate-700">
                                        Equipo disponible
                                    </span>

                                    <select
                                        wire:model="equipo_electronico_id"
                                        class="form-input mt-2 w-full"
                                    >
                                        <option value="">
                                            Selecciona un equipo
                                        </option>

                                        @foreach ($equiposDisponiblesLista as $equipo)

                                            <option value="{{ $equipo->id }}">
                                                {{ $equipo->tipo_dispositivo }}
                                                · {{ $equipo->marca }}
                                                · {{ $equipo->modelo }}
                                                · {{ $equipo->no_serie }}
                                            </option>

                                        @endforeach
                                    </select>

                                    @error('equipo_electronico_id')
                                        <span class="field-error">{{ $message }}</span>
                                    @enderror
                                </label>


                                <label>
                                    <span class="text-sm font-semibold text-slate-700">
                                        Trabajador
                                    </span>

                                    <select
                                        wire:model.live="trabajador_id"
                                        class="form-input mt-2 w-full"
                                    >
                                        <option value="">
                                            Selecciona un trabajador
                                        </option>

                                        @foreach ($trabajadores as $trabajador)

                                            <option value="{{ $trabajador->id }}">
                                                {{ $trabajador->nt }}
                                                · {{ $trabajador->nombre }}
                                                {{ $trabajador->apellido_paterno }}
                                            </option>

                                        @endforeach
                                    </select>

                                    @error('trabajador_id')
                                        <span class="field-error">{{ $message }}</span>
                                    @enderror
                                    @if ($selectedAssignmentWorker?->disponibilidadLaboral() === 'Incapacitado')
                                        <span role="status" class="mt-2 block rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm font-semibold text-amber-900">
                                            El trabajador tiene una incapacidad vigente.
                                        </span>
                                    @endif
                                </label>


                                <label>
                                    <span class="text-sm font-semibold text-slate-700">
                                        Fecha de asignación
                                    </span>

                                    <input
                                        type="date"
                                        wire:model="asignacion_fecha_alta"
                                        class="form-input mt-2 w-full"
                                    >

                                    @error('asignacion_fecha_alta')
                                        <span class="field-error">{{ $message }}</span>
                                    @enderror
                                </label>

                            </div>


                            <div
                                class="mt-8 flex justify-end
                                       border-t border-slate-100 pt-5"
                            >
                                <button
                                    type="submit"
                                    wire:loading.attr="disabled"
                                    class="rounded-xl bg-red-900
                                           px-6 py-3
                                           text-sm font-semibold text-white
                                           shadow-lg shadow-red-900/20
                                           hover:bg-red-800
                                           disabled:opacity-60"
                                >
                                    Asignar equipo
                                </button>
                            </div>

                        </form>

                    </section>

                @endif


                {{-- ================================================= --}}
                {{-- REGISTRO DE FALLAS                                --}}
                {{-- ================================================= --}}

                @if ($section === 'fallas')

                    <section>

                        <div class="mb-7">
                            <p
                                class="text-xs font-bold uppercase
                                       tracking-[0.2em] text-red-800"
                            >
                                Incidencias
                            </p>

                            <h1 class="mt-2 text-3xl font-black text-slate-950">
                                Registro de fallas
                            </h1>
                            <p class="mt-1 text-sm text-slate-500">
                                Fallas pendientes de resolución.
                            </p>
                        </div>


                        @can('create', App\Models\FallaEquipoElectronico::class)

                            <form
                                wire:submit="saveFalla"
                                class="mb-8 rounded-3xl
                                       border border-slate-200
                                       bg-white p-7 shadow-sm"
                            >

                                <div class="grid grid-cols-2 gap-5">

                                    <label class="col-span-2">

                                        <span class="text-sm font-semibold text-slate-700">
                                            Equipo
                                        </span>

                                        <select
                                            wire:model="falla_equipo_electronico_id"
                                            class="form-input mt-2 w-full"
                                        >
                                            <option value="">
                                                Selecciona un equipo
                                            </option>

                                            @foreach ($todosEquipos as $equipo)

                                                <option value="{{ $equipo->id }}">
                                                    {{ $equipo->tipo_dispositivo }}
                                                    · {{ $equipo->marca }}
                                                    · {{ $equipo->no_serie }}
                                                </option>

                                            @endforeach
                                        </select>

                                        @error('falla_equipo_electronico_id')
                                            <span class="field-error">{{ $message }}</span>
                                        @enderror

                                    </label>


                                    <label>
                                        <span class="text-sm font-semibold text-slate-700">
                                            Falla
                                        </span>

                                        <input
                                            type="text"
                                            wire:model="falla"
                                            class="form-input mt-2 w-full"
                                        >

                                        @error('falla')
                                            <span class="field-error">{{ $message }}</span>
                                        @enderror
                                    </label>


                                    <label>
                                        <span class="text-sm font-semibold text-slate-700">
                                            Fecha
                                        </span>

                                        <input
                                            type="date"
                                            wire:model="falla_fecha"
                                            class="form-input mt-2 w-full"
                                        >

                                        @error('falla_fecha')
                                            <span class="field-error">{{ $message }}</span>
                                        @enderror
                                    </label>


                                    <label class="col-span-2">

                                        <span class="text-sm font-semibold text-slate-700">
                                            Descripción
                                        </span>

                                        <textarea
                                            wire:model="descripcion"
                                            rows="4"
                                            class="form-input mt-2 w-full"
                                        ></textarea>

                                        @error('descripcion')
                                            <span class="field-error">{{ $message }}</span>
                                        @enderror

                                    </label>

                                </div>


                                <div class="mt-6 flex justify-end">

                                    <button
                                        type="submit"
                                        wire:loading.attr="disabled"
                                        class="rounded-xl bg-red-900
                                               px-6 py-3
                                               text-sm font-semibold text-white
                                               hover:bg-red-800
                                               disabled:opacity-60"
                                    >
                                        Registrar falla
                                    </button>

                                </div>

                            </form>

                        @endcan


                        {{-- Tabla de fallas pendientes --}}
                        <div
                            class="overflow-hidden rounded-3xl
                                   border border-slate-200
                                   bg-white shadow-sm"
                        >

                            <table class="min-w-full divide-y divide-slate-200">

                                <thead class="bg-slate-50">

                                    <tr
                                        class="text-left text-xs font-bold
                                               uppercase tracking-wide
                                               text-slate-500"
                                    >
                                        <th class="px-6 py-4">Equipo</th>
                                        <th class="px-6 py-4">Falla</th>
                                        <th class="px-6 py-4">Descripción</th>
                                        <th class="px-6 py-4">Fecha</th>
                                        <th class="px-6 py-4">Acciones</th>
                                    </tr>

                                </thead>


                                <tbody class="divide-y divide-slate-100">

                                    @forelse ($fallas as $registro)

                                        <tr wire:key="falla-{{ $registro->id }}">

                                            <td class="px-6 py-4 text-sm">
                                                {{ $registro->equipoElectronico?->tipo_dispositivo }}
                                                ·
                                                {{ $registro->equipoElectronico?->no_serie }}
                                            </td>

                                            <td class="px-6 py-4 text-sm font-semibold text-slate-900">
                                                {{ $registro->falla }}
                                            </td>

                                            <td class="max-w-md px-6 py-4 text-sm text-slate-600">
                                                {{ $registro->descripcion }}
                                            </td>

                                            <td class="px-6 py-4 text-sm text-slate-600">
                                                {{ $registro->fecha?->format('d/m/Y') }}
                                            </td>

                                            <td class="px-6 py-4">
                                                <div class="flex flex-wrap gap-2">

                                                    {{-- Marcar como solucionada --}}
                                                    @can('update', $registro)
                                                        <button
                                                            type="button"
                                                            wire:click="beginResolveFalla({{ $registro->id }})"
                                                            class="rounded-lg bg-emerald-50
                                                                   px-3 py-2
                                                                   text-xs font-bold
                                                                   text-emerald-800
                                                                   hover:bg-emerald-100"
                                                        >
                                                            Marcar solucionada
                                                        </button>
                                                    @endcan

                                                    @can('delete', $registro)
                                                        <button
                                                            type="button"
                                                            wire:click="deleteFalla({{ $registro->id }})"
                                                            wire:confirm="¿Eliminar este registro de falla?"
                                                            class="rounded-lg bg-red-50
                                                                   px-3 py-2
                                                                   text-xs font-bold
                                                                   text-red-800
                                                                   hover:bg-red-100"
                                                        >
                                                            Eliminar
                                                        </button>
                                                    @endcan

                                                </div>
                                            </td>

                                        </tr>

                                        {{-- Formulario inline de resolución --}}
                                        @if ($resolvingFallaId === $registro->id)
                                            <tr wire:key="resolve-falla-{{ $registro->id }}">
                                                <td colspan="5" class="bg-emerald-50 px-6 py-5">
                                                    <p class="mb-4 text-sm font-bold text-emerald-900">
                                                        Registrar solución aplicada
                                                    </p>
                                                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                                        <label>
                                                            <span class="text-xs font-semibold uppercase text-slate-600">Fecha de solución</span>
                                                            <input
                                                                type="date"
                                                                wire:model="falla_fecha_solucion"
                                                                class="form-input mt-1 w-full"
                                                                min="{{ $registro->fecha?->format('Y-m-d') }}"
                                                            >
                                                            @error('falla_fecha_solucion')
                                                                <span class="field-error">{{ $message }}</span>
                                                            @enderror
                                                        </label>
                                                        <label class="sm:col-span-1">
                                                            <span class="text-xs font-semibold uppercase text-slate-600">Solución aplicada</span>
                                                            <textarea
                                                                wire:model="falla_solucion"
                                                                rows="2"
                                                                class="form-input mt-1 w-full"
                                                                placeholder="Describe la acción correctiva…"
                                                            ></textarea>
                                                            @error('falla_solucion')
                                                                <span class="field-error">{{ $message }}</span>
                                                            @enderror
                                                        </label>
                                                    </div>
                                                    <div class="mt-4 flex gap-3">
                                                        <button
                                                            type="button"
                                                            wire:click="resolveFalla"
                                                            class="rounded-lg bg-emerald-700 px-4 py-2 text-xs font-bold text-white hover:bg-emerald-800"
                                                        >
                                                            Confirmar solución
                                                        </button>
                                                        <button
                                                            type="button"
                                                            wire:click="cancelResolveFalla"
                                                            class="rounded-lg border border-slate-300 px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50"
                                                        >
                                                            Cancelar
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        @endif

                                    @empty

                                        <tr>
                                            <td
                                                colspan="5"
                                                class="px-6 py-12 text-center
                                                       text-sm text-slate-500"
                                            >
                                                No hay fallas pendientes.
                                            </td>
                                        </tr>

                                    @endforelse

                                </tbody>

                            </table>


                            @if ($fallas->hasPages())

                                <div class="border-t border-slate-100 px-6 py-4">
                                    {{ $fallas->links() }}
                                </div>

                            @endif

                        </div>

                    </section>

                @endif


                {{-- ================================================= --}}
                {{-- HISTORIAL DE FALLAS                               --}}
                {{-- ================================================= --}}

                @if ($section === 'historial-fallas')

                    <section>

                        <div class="mb-7">
                            <p class="text-xs font-bold uppercase tracking-[0.2em] text-red-800">
                                Incidencias
                            </p>
                            <h1 class="mt-2 text-3xl font-black text-slate-950">
                                Historial de fallas
                            </h1>
                            <p class="mt-1 text-sm text-slate-500">
                                Fallas resueltas. Solo lectura.
                            </p>
                        </div>

                        {{-- Búsqueda --}}
                        <div class="mb-6">
                            <input
                                type="search"
                                wire:model.live.debounce.300ms="search"
                                placeholder="Buscar por equipo, marca, modelo, número de serie…"
                                class="form-input w-full max-w-lg"
                            >
                        </div>

                        {{-- Tarjetas --}}
                        <div class="space-y-4">

                            @forelse ($historialFallas as $registro)

                                @php
                                    $trabajadorAsignado = $registro->equipoElectronico
                                        ?->asignaciones
                                        ->first(fn ($a) => $a->fecha_baja === null)
                                        ?->trabajador;
                                @endphp

                                <article
                                    wire:key="hfalla-{{ $registro->id }}"
                                    class="rounded-2xl border border-slate-200 bg-white shadow-sm"
                                >
                                    {{-- Encabezado de la tarjeta --}}
                                    <header class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 px-6 py-4">
                                        <div class="min-w-0">
                                            <p class="text-base font-bold text-slate-900 leading-snug">
                                                {{ $registro->equipoElectronico?->tipo_dispositivo }}
                                                <span class="text-slate-400">·</span>
                                                {{ $registro->equipoElectronico?->marca }}
                                                {{ $registro->equipoElectronico?->modelo }}
                                            </p>
                                            <p class="mt-0.5 font-mono text-xs text-slate-500">
                                                {{ $registro->equipoElectronico?->no_serie ?? 'Sin número de serie' }}
                                            </p>
                                        </div>
                                        <span class="shrink-0 inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-200">
                                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                            Solucionada
                                        </span>
                                    </header>

                                    {{-- Cuerpo en dos columnas --}}
                                    <div class="grid grid-cols-1 gap-6 px-6 py-5 sm:grid-cols-2">

                                        {{-- Columna izquierda: datos de la falla --}}
                                        <div class="space-y-4">
                                            <div>
                                                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">
                                                    Tipo de falla
                                                </dt>
                                                <dd class="mt-1 text-sm font-semibold text-slate-900">
                                                    {{ $registro->falla }}
                                                </dd>
                                            </div>
                                            <div>
                                                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">
                                                    Descripción
                                                </dt>
                                                <dd class="mt-1 text-sm leading-relaxed text-slate-700 whitespace-pre-line">
                                                    {{ $registro->descripcion }}
                                                </dd>
                                            </div>
                                            <div>
                                                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">
                                                    Fecha de falla
                                                </dt>
                                                <dd class="mt-1 text-sm text-slate-700">
                                                    {{ $registro->fecha?->format('d/m/Y') ?? '—' }}
                                                </dd>
                                            </div>
                                        </div>

                                        {{-- Columna derecha: resolución y asignación --}}
                                        <div class="space-y-4 sm:border-l sm:border-slate-100 sm:pl-6">
                                            <div>
                                                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">
                                                    Solución aplicada
                                                </dt>
                                                <dd class="mt-1 text-sm leading-relaxed text-slate-700 whitespace-pre-line">
                                                    {{ $registro->solucion ?? '—' }}
                                                </dd>
                                            </div>
                                            <div>
                                                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">
                                                    Fecha de solución
                                                </dt>
                                                <dd class="mt-1 text-sm font-semibold text-emerald-700">
                                                    {{ $registro->fecha_solucion?->format('d/m/Y') ?? '—' }}
                                                </dd>
                                            </div>
                                            <div>
                                                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">
                                                    Trabajador asignado
                                                </dt>
                                                <dd class="mt-1 text-sm text-slate-700">
                                                    @if ($trabajadorAsignado)
                                                        <span class="font-semibold text-slate-900">
                                                            {{ $trabajadorAsignado->nombre }}
                                                            {{ $trabajadorAsignado->apellido_paterno }}
                                                            {{ $trabajadorAsignado->apellido_materno }}
                                                        </span>
                                                        @if ($trabajadorAsignado->nt)
                                                            <span class="ml-1 text-xs text-slate-400">
                                                                · NT {{ $trabajadorAsignado->nt }}
                                                            </span>
                                                        @endif
                                                    @else
                                                        <span class="text-slate-400">Sin asignar</span>
                                                    @endif
                                                </dd>
                                            </div>
                                        </div>

                                    </div>
                                </article>

                            @empty

                                <p class="rounded-2xl border border-dashed border-slate-200 px-6 py-12 text-center text-sm text-slate-500">
                                    No hay fallas solucionadas en el historial.
                                </p>

                            @endforelse

                        </div>

                        {{-- Paginación --}}
                        @if ($historialFallas->hasPages())
                            <div class="mt-6">
                                {{ $historialFallas->links() }}
                            </div>
                        @endif

                    </section>

                @endif


                {{-- ================================================= --}}
                {{-- ROBO / EXTRAVÍO                                   --}}
                {{-- ================================================= --}}

                @if ($section === 'robo-extravio')

                    <section>
                        <div class="mb-7">
                            <p class="text-xs font-bold uppercase tracking-[0.2em] text-red-800">
                                Incidencias patrimoniales
                            </p>
                            <h1 class="mt-2 text-3xl font-black text-slate-950">
                                Registro de robo / extravío
                            </h1>
                            <p class="mt-2 text-sm text-slate-500">
                                Registra el evento sin alterar el estado administrativo ni las asignaciones del equipo.
                            </p>
                        </div>

                        @can('create', App\Models\IncidenciaEquipoElectronico::class)
                            <form
                                wire:submit="saveIncidenciaPatrimonial"
                                class="mb-8 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-7"
                            >
                                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                                    <label class="block text-sm font-semibold text-slate-700 sm:col-span-2">
                                        Equipo
                                        <select
                                            wire:model="incidencia_equipo_electronico_id"
                                            class="form-input mt-2 w-full"
                                        >
                                            <option value="">Selecciona un equipo</option>
                                            @foreach ($todosEquipos as $equipo)
                                                <option value="{{ $equipo->id }}">
                                                    {{ $equipo->tipo_dispositivo }}
                                                    · {{ $equipo->marca }}
                                                    · {{ $equipo->modelo }}
                                                    · Serie {{ $equipo->no_serie }}
                                                </option>
                                            @endforeach
                                        </select>
                                        @error('incidencia_equipo_electronico_id')
                                            <span class="field-error">{{ $message }}</span>
                                        @enderror
                                    </label>

                                    <label class="block text-sm font-semibold text-slate-700">
                                        Tipo de evento
                                        <select wire:model="incidencia_tipo" class="form-input mt-2 w-full">
                                            <option value="">Selecciona</option>
                                            <option value="robo">Robo</option>
                                            <option value="extravío">Extravío</option>
                                        </select>
                                        @error('incidencia_tipo')
                                            <span class="field-error">{{ $message }}</span>
                                        @enderror
                                    </label>

                                    <label class="block text-sm font-semibold text-slate-700">
                                        Fecha
                                        <input
                                            type="date"
                                            wire:model="incidencia_fecha"
                                            class="form-input mt-2 w-full"
                                        >
                                        @error('incidencia_fecha')
                                            <span class="field-error">{{ $message }}</span>
                                        @enderror
                                    </label>

                                    <label class="block text-sm font-semibold text-slate-700 sm:col-span-2">
                                        Observaciones (opcional)
                                        <textarea
                                            wire:model="incidencia_observaciones"
                                            rows="3"
                                            class="form-input mt-2 w-full"
                                        ></textarea>
                                        @error('incidencia_observaciones')
                                            <span class="field-error">{{ $message }}</span>
                                        @enderror
                                    </label>
                                </div>

                                <div class="mt-6 flex justify-end">
                                    <button
                                        type="submit"
                                        wire:loading.attr="disabled"
                                        class="w-full rounded-xl bg-red-900 px-6 py-3 text-sm font-semibold text-white hover:bg-red-800 disabled:opacity-60 sm:w-auto"
                                    >
                                        Registrar evento
                                    </button>
                                </div>
                            </form>
                        @endcan

                        <div class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
                            <div class="border-b border-slate-100 px-6 py-5">
                                <h2 class="text-lg font-bold text-slate-950">Historial de eventos</h2>
                            </div>

                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-slate-200">
                                    <thead class="bg-slate-50">
                                        <tr class="text-left text-xs font-bold uppercase tracking-wide text-slate-500">
                                            <th class="px-6 py-4">Equipo</th>
                                            <th class="px-6 py-4">Tipo</th>
                                            <th class="px-6 py-4">Fecha</th>
                                            <th class="px-6 py-4">Observaciones</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @forelse ($incidenciasPatrimoniales as $incidencia)
                                            <tr wire:key="incidencia-patrimonial-{{ $incidencia->id }}">
                                                <td class="px-6 py-4 text-sm">
                                                    <p class="font-semibold text-slate-900">
                                                        {{ $incidencia->equipoElectronico?->tipo_dispositivo ?? 'Equipo dado de baja' }}
                                                    </p>
                                                    <p class="mt-1 text-slate-600">
                                                        {{ $incidencia->equipoElectronico?->marca }}
                                                        {{ $incidencia->equipoElectronico?->modelo }}
                                                        · Serie {{ $incidencia->equipoElectronico?->no_serie ?? '#'.$incidencia->equipo_electronico_id }}
                                                    </p>
                                                </td>
                                                <td class="px-6 py-4 text-sm font-semibold text-slate-900">
                                                    {{ $incidencia->tipo_label }}
                                                </td>
                                                <td class="whitespace-nowrap px-6 py-4 text-sm text-slate-600">
                                                    {{ $incidencia->fecha?->format('d/m/Y') }}
                                                </td>
                                                <td class="max-w-md px-6 py-4 text-sm text-slate-600">
                                                    {{ $incidencia->observaciones ?: 'Sin observaciones' }}
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="4" class="px-6 py-12 text-center text-sm text-slate-500">
                                                    No hay eventos registrados.
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>

                            @if ($incidenciasPatrimoniales->hasPages())
                                <div class="border-t border-slate-100 px-6 py-4">
                                    {{ $incidenciasPatrimoniales->links() }}
                                </div>
                            @endif
                        </div>
                    </section>

                @endif


                {{-- ================================================= --}}
                {{-- DISPOSITIVOS POR USUARIO                          --}}
                {{-- ================================================= --}}

                @if ($section === 'dispositivos-usuario')

                    <section>

                        <div class="mb-7">

                            <p
                                class="text-xs font-bold uppercase
                                       tracking-[0.2em] text-red-800"
                            >
                                Asignaciones
                            </p>

                            <h1 class="mt-2 text-3xl font-black text-slate-950">
                                Dispositivos por usuario
                            </h1>

                            <p class="mt-2 text-sm text-slate-500">
                                Consulta asignaciones activas e históricas
                                y libera equipos cuando corresponda.
                            </p>

                        </div>


                        <div
                            class="overflow-hidden rounded-3xl
                                   border border-slate-200
                                   bg-white shadow-sm"
                        >

                            <table class="min-w-full divide-y divide-slate-200">

                                <thead class="bg-slate-50">

                                    <tr
                                        class="text-left text-xs font-bold
                                               uppercase tracking-wide
                                               text-slate-500"
                                    >
                                        <th class="px-6 py-4">Trabajador</th>
                                        <th class="px-6 py-4">Equipo</th>
                                        <th class="px-6 py-4">Serie</th>
                                        <th class="px-6 py-4">Asignado</th>
                                        <th class="px-6 py-4">Baja</th>
                                        <th class="px-6 py-4">Estado</th>
                                        <th class="px-6 py-4">Acciones</th>
                                    </tr>

                                </thead>


                                <tbody class="divide-y divide-slate-100">

                                    @forelse ($asignaciones as $asignacion)

                                        <tr wire:key="asignacion-{{ $asignacion->id }}">

                                            <td class="px-6 py-4 text-sm">

                                                <p class="font-semibold text-slate-900">
                                                    {{ $asignacion->trabajador?->nombre }}
                                                    {{ $asignacion->trabajador?->apellido_paterno }}
                                                </p>

                                                <p class="text-xs text-slate-500">
                                                    NT:
                                                    {{ $asignacion->trabajador?->nt }}
                                                </p>

                                            </td>


                                            <td class="px-6 py-4 text-sm">

                                                {{ $asignacion->equipoElectronico?->tipo_dispositivo }}

                                                ·

                                                {{ $asignacion->equipoElectronico?->marca }}

                                            </td>


                                            <td class="px-6 py-4 text-sm">
                                                {{ $asignacion->equipoElectronico?->no_serie }}
                                            </td>


                                            <td class="px-6 py-4 text-sm">
                                                {{ $asignacion->fecha_alta?->format('d/m/Y') }}
                                            </td>


                                            <td class="px-6 py-4 text-sm">
                                                {{ $asignacion->fecha_baja?->format('d/m/Y') ?? '—' }}
                                            </td>


                                            <td class="px-6 py-4">

                                                @if ($asignacion->fecha_baja)

                                                    <span
                                                        class="rounded-full bg-slate-100
                                                               px-3 py-1
                                                               text-xs font-semibold
                                                               text-slate-600"
                                                    >
                                                        Liberado
                                                    </span>

                                                @else

                                                    <span
                                                        class="rounded-full bg-emerald-50
                                                               px-3 py-1
                                                               text-xs font-semibold
                                                               text-emerald-700"
                                                    >
                                                        Activo
                                                    </span>

                                                @endif

                                            </td>


                                            <td class="px-6 py-4">

                                                @if (! $asignacion->fecha_baja)

                                                    @can('update', $asignacion)

                                                        <button
                                                            type="button"
                                                            wire:click="releaseAssignment({{ $asignacion->id }})"
                                                            wire:confirm="¿Liberar este equipo?"
                                                            class="rounded-lg bg-red-50
                                                                   px-3 py-2
                                                                   text-xs font-bold
                                                                   text-red-800
                                                                   hover:bg-red-100"
                                                        >
                                                            Liberar
                                                        </button>

                                                    @endcan

                                                @endif

                                            </td>

                                        </tr>

                                    @empty

                                        <tr>
                                            <td
                                                colspan="7"
                                                class="px-6 py-12
                                                       text-center
                                                       text-sm text-slate-500"
                                            >
                                                No hay asignaciones registradas.
                                            </td>
                                        </tr>

                                    @endforelse

                                </tbody>

                            </table>


                            @if ($asignaciones->hasPages())

                                <div class="border-t border-slate-100 px-6 py-4">
                                    {{ $asignaciones->links() }}
                                </div>

                            @endif

                        </div>

                    </section>

                @endif


                {{-- ================================================= --}}
                {{-- INVENTARIO                                        --}}
                {{-- ================================================= --}}

                @if ($section === 'inventario')

                    <section
                        class="overflow-hidden rounded-3xl
                               border border-slate-200
                               bg-white
                               shadow-xl shadow-slate-900/5"
                    >

                        <div class="border-b border-slate-100 px-6 py-6">

                            <div class="flex items-center justify-between gap-5">

                                <div class="flex items-center gap-4">

                                    <div class="h-10 w-1 rounded-full bg-red-800"></div>

                                    <div>

                                        <h2 class="text-xl font-bold text-slate-950">
                                            Inventario de equipos
                                        </h2>

                                        <p class="mt-1 text-sm text-slate-500">
                                            Inventario tecnológico de la Gerencia de Sistemas.
                                        </p>

                                    </div>

                                </div>


                                <div class="relative w-96">

                                    <svg
                                        class="pointer-events-none absolute
                                               left-4 top-1/2 h-5 w-5
                                               -translate-y-1/2
                                               text-slate-400"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                        aria-hidden="true"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-width="1.8"
                                            d="m21 21-4.3-4.3m1.3-5.7a7 7 0 1 1-14 0 7 7 0 0 1 14 0Z"
                                        />
                                    </svg>

                                    <input
                                        type="search"
                                        wire:model.live.debounce.350ms="search"
                                        placeholder="Equipo, marca, serie, obra o usuario..."
                                        class="w-full rounded-xl
                                               border border-slate-200
                                               bg-slate-50
                                               py-3 pl-12 pr-4
                                               text-sm outline-none
                                               transition
                                               focus:border-red-700
                                               focus:bg-white
                                               focus:ring-4
                                               focus:ring-red-700/10"
                                    >

                                </div>

                            </div>

                        </div>


                        <div class="overflow-x-auto">

                            <table class="min-w-full divide-y divide-slate-200">

                                <thead class="bg-slate-50/80">

                                    <tr
                                        class="text-left text-xs font-bold
                                               uppercase tracking-wider
                                               text-slate-500"
                                    >
                                        <th class="px-6 py-4">Foto</th>
                                        <th class="px-6 py-4">Tipo</th>
                                        <th class="px-6 py-4">Marca / modelo</th>
                                        <th class="px-6 py-4">Número de serie</th>
                                        <th class="px-6 py-4">Activo / inactivo</th>
                                        <th class="px-6 py-4">Incidencia patrimonial</th>
                                        <th class="px-6 py-4">Asignación</th>
                                        <th class="px-6 py-4">Acciones</th>
                                    </tr>

                                </thead>


                                <tbody class="divide-y divide-slate-100 bg-white">

                                    @forelse ($equipos as $equipo)

                                        @php
                                            $asignacionActual =
                                                $equipo->asignaciones->first();

                                            $trabajador =
                                                $asignacionActual?->trabajador;

                                            $estadoEquipo = match (mb_strtolower($equipo->act_ina)) {
                                                'activo' => 'Activo',
                                                'inactivo' => 'Inactivo',
                                                default => $equipo->act_ina,
                                            };
                                            $estadoIncidencia = $equipo->incidenciaPatrimonialEstado;
                                            $tieneFallaPendiente = isset($equiposConFallaPendiente[$equipo->id]);
                                        @endphp


                                        <tr
                                            wire:key="inventario-equipo-{{ $equipo->id }}"
                                            class="transition hover:bg-red-50/40"
                                        >

                                            <td class="whitespace-nowrap px-6 py-4">
                                                @if ($equipoFotoUrls[$equipo->id] ?? null)
                                                    <img
                                                        src="{{ $equipoFotoUrls[$equipo->id] }}"
                                                        alt="Fotografía de {{ $equipo->tipo_dispositivo }}"
                                                        class="h-12 w-12 rounded-lg border border-slate-200 object-cover"
                                                    >
                                                @else
                                                    <span class="text-xs font-medium text-slate-400">
                                                        Sin fotografía
                                                    </span>
                                                @endif
                                            </td>

                                            <td class="whitespace-nowrap px-6 py-4">

                                                <p class="font-semibold text-slate-900">
                                                    {{ $equipo->tipo_dispositivo }}
                                                </p>

                                                <p class="mt-1 text-xs text-slate-400">
                                                    ID #{{ $equipo->id }}
                                                </p>

                                            </td>

                                            <td class="px-6 py-4 text-sm">

                                                <p class="font-medium text-slate-900">
                                                    {{ $equipo->marca }}
                                                </p>

                                                <p class="text-slate-500">
                                                    {{ $equipo->modelo }}
                                                </p>

                                            </td>


                                            <td class="px-6 py-4 text-sm">
                                                {{ $equipo->no_serie }}
                                            </td>

                                            <td class="px-6 py-4">
                                                <span
                                                    class="rounded-full px-3 py-1 text-xs font-semibold
                                                        {{ mb_strtolower($equipo->act_ina) === 'activo'
                                                            ? 'bg-emerald-50 text-emerald-700'
                                                            : 'bg-slate-100 text-slate-700' }}"
                                                >
                                                    {{ $estadoEquipo }}
                                                </span>
                                            </td>

                                                <td class="px-6 py-4">
                                                    <span
                                                        class="rounded-full px-3 py-1 text-xs font-semibold
                                                            {{ in_array($estadoIncidencia, ['Robado', 'Extraviado'], true)
                                                                ? 'bg-red-50 text-red-800'
                                                                : ($estadoIncidencia === 'Registro legado por revisar'
                                                                    ? 'bg-amber-50 text-amber-800'
                                                                    : 'bg-slate-100 text-slate-600') }}"
                                                    >
                                                        {{ $estadoIncidencia }}
                                                    </span>
                                                    @if ($tieneFallaPendiente)
                                                        <span class="ml-1 rounded-full bg-orange-50 px-3 py-1 text-xs font-semibold text-orange-700">
                                                            Con falla
                                                        </span>
                                                    @endif
                                                </td>


                                            <td class="px-6 py-4 text-sm">

                                                @if ($trabajador)

                                                    <p class="font-medium text-slate-900">
                                                        {{ $trabajador->nombre }}
                                                        {{ $trabajador->apellido_paterno }}
                                                    </p>

                                                    <p class="text-xs text-slate-500">
                                                        NT:
                                                        {{ $trabajador->nt }}
                                                    </p>

                                                @else

                                                    <span
                                                        class="rounded-full
                                                               bg-emerald-50
                                                               px-3 py-1
                                                               text-xs font-semibold
                                                               text-emerald-700"
                                                    >
                                                        Disponible
                                                    </span>

                                                @endif

                                            </td>


                                            <td class="px-6 py-4">

                                                <div class="flex gap-2">

                                                    @can('view', $equipo)

                                                        <button
                                                            type="button"
                                                            wire:click="viewEquipoDetails({{ $equipo->id }})"
                                                            class="rounded-lg
                                                                   bg-red-50
                                                                   px-3 py-2
                                                                   text-xs font-bold
                                                                   text-red-800
                                                                   hover:bg-red-100"
                                                        >
                                                            Ver detalles
                                                        </button>

                                                    @endcan

                                                    @can('update', $equipo)

                                                        <button
                                                            type="button"
                                                            wire:click="editEquipo({{ $equipo->id }})"
                                                            class="rounded-lg
                                                                   bg-amber-50
                                                                   px-3 py-2
                                                                   text-xs font-bold
                                                                   text-amber-700
                                                                   hover:bg-amber-100"
                                                        >
                                                            Editar
                                                        </button>

                                                    @endcan


                                                    @can('delete', $equipo)

                                                        <button
                                                            type="button"
                                                            wire:click="deleteEquipo({{ $equipo->id }})"
                                                            wire:confirm="¿Seguro que deseas dar de baja este equipo?"
                                                            class="rounded-lg
                                                                   bg-red-50
                                                                   px-3 py-2
                                                                   text-xs font-bold
                                                                   text-red-800
                                                                   hover:bg-red-100"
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
                                                colspan="8"
                                                class="px-6 py-16 text-center
                                                       text-sm text-slate-500"
                                            >
                                                No hay equipos registrados.
                                            </td>

                                        </tr>

                                    @endforelse

                                </tbody>

                            </table>

                        </div>


                        @if ($equipos->hasPages())

                            <div
                                class="border-t border-slate-100
                                       bg-slate-50/50
                                       px-6 py-4"
                            >
                                {{ $equipos->links() }}
                            </div>

                        @endif

                    </section>

                @endif

                @if ($detalleEquipo)
                    {{-- ============================================================
                         MODAL: VER DETALLES — FICHA TÉCNICA DE EQUIPO
                         Backdrop: cierra al hacer clic fuera del panel.
                         El panel tiene max-h-[90vh] con scroll propio; el encabezado
                         queda sticky para que el botón Cerrar siempre sea accesible.
                    ================================================================= --}}
                    <div
                        class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-950/60 p-4 pt-8 backdrop-blur-sm sm:items-center sm:pt-4"
                        role="dialog"
                        aria-modal="true"
                        aria-labelledby="detalle-equipo-titulo"
                        wire:click.self="closeEquipoDetails"
                    >
                        <section class="w-full max-w-5xl rounded-3xl border border-slate-200 bg-white shadow-2xl">

                            {{-- ── ENCABEZADO STICKY ── --}}
                            <header class="sticky top-0 z-10 flex items-start justify-between gap-4 rounded-t-3xl border-b border-slate-100 bg-white/95 px-6 py-5 backdrop-blur sm:px-8 sm:py-6">
                                <div class="min-w-0">
                                    <p class="text-xs font-bold uppercase tracking-[0.2em] text-red-800">
                                        Inventario · Equipo #{{ $detalleEquipo->id }}
                                    </p>
                                    <h2 id="detalle-equipo-titulo" class="mt-1.5 truncate text-xl font-black text-slate-950 sm:text-2xl">
                                        {{ $detalleEquipo->tipo_dispositivo }}
                                        <span class="font-semibold text-slate-500">·</span>
                                        {{ $detalleEquipo->marca }} {{ $detalleEquipo->modelo }}
                                    </h2>
                                </div>
                                <button
                                    type="button"
                                    wire:click="closeEquipoDetails"
                                    aria-label="Cerrar detalles"
                                    class="shrink-0 rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 transition hover:bg-slate-50 hover:text-slate-900"
                                >
                                    Cerrar
                                </button>
                            </header>

                            {{-- ── CUERPO: FOTO (izq.) + DATOS (der.) ── --}}
                            @php
                                $detalleEstadoEquipo = match (mb_strtolower((string) $detalleEquipo->act_ina)) {
                                    'activo'   => 'Activo',
                                    'inactivo' => 'Inactivo',
                                    default    => $detalleEquipo->act_ina ?? 'No registrado',
                                };
                                $detalleEsActivo   = mb_strtolower((string) $detalleEquipo->act_ina) === 'activo';
                                $detalleIncidencia = $detalleEquipo->incidenciaPatrimonialEstado;
                                $detalleIncidenciaClase = match (true) {
                                    in_array($detalleIncidencia, ['Robado', 'Extraviado'], true)  => 'bg-red-50 text-red-800 ring-red-200',
                                    $detalleIncidencia === 'Registro legado por revisar'          => 'bg-amber-50 text-amber-800 ring-amber-200',
                                    default                                                       => 'bg-slate-100 text-slate-600 ring-slate-200',
                                };
                                $asignacionActual = $detalleEquipo->asignaciones
                                    ->first(fn ($a) => $a->fecha_baja === null);
                            @endphp

                            <div class="flex flex-col gap-0 md:flex-row">

                                {{-- ── COLUMNA IZQUIERDA: FOTOGRAFÍA (35 %) ── --}}
                                <div class="flex shrink-0 flex-col items-center border-b border-slate-100 bg-slate-50 p-6 md:w-[35%] md:max-w-xs md:items-start md:rounded-bl-3xl md:border-b-0 md:border-r md:p-7">

                                    {{-- Foto: tamaño acotado, sin recorte --}}
                                    @if ($detalleFotoUrl)
                                        <div class="w-full max-w-[280px] overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm md:max-w-full">
                                            <img
                                                src="{{ $detalleFotoUrl }}"
                                                alt="Fotografía de {{ $detalleEquipo->tipo_dispositivo }}"
                                                class="max-h-[260px] w-full object-contain p-2 sm:max-h-[300px] md:max-h-[260px]"
                                            >
                                        </div>
                                    @else
                                        <div class="flex h-[180px] w-full max-w-[280px] items-center justify-center rounded-2xl border border-dashed border-slate-300 bg-white px-4 text-center text-sm font-semibold text-slate-400 md:max-w-full md:h-[200px]">
                                            Sin fotografía
                                        </div>
                                    @endif

                                    {{-- Badges de estado bajo la foto --}}
                                    <div class="mt-5 flex flex-wrap gap-2">
                                        <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold ring-1 {{ $detalleEsActivo ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : 'bg-slate-100 text-slate-600 ring-slate-200' }}">
                                            <span class="h-1.5 w-1.5 rounded-full {{ $detalleEsActivo ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                            {{ $detalleEstadoEquipo }}
                                        </span>
                                        <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold ring-1 {{ $detalleIncidenciaClase }}">
                                            {{ $detalleIncidencia }}
                                        </span>
                                    </div>

                                    {{-- Asignación actual destacada --}}
                                    <div class="mt-5 w-full rounded-xl border border-slate-200 bg-white p-4 text-sm shadow-sm">
                                        <p class="text-xs font-bold uppercase tracking-wider text-red-900">
                                            Asignación actual
                                        </p>
                                        @if ($asignacionActual?->trabajador)
                                            <p class="mt-2 font-semibold text-slate-800">
                                                {{ $asignacionActual->trabajador->nombre }}
                                                {{ $asignacionActual->trabajador->apellido_paterno }}
                                                {{ $asignacionActual->trabajador->apellido_materno }}
                                            </p>
                                            @if ($asignacionActual->trabajador->nt)
                                                <p class="mt-0.5 text-xs text-slate-500">
                                                    NT: {{ $asignacionActual->trabajador->nt }}
                                                </p>
                                            @endif
                                            <p class="mt-1 text-xs text-slate-500">
                                                Desde: {{ $asignacionActual->fecha_alta?->format('d/m/Y') ?? 'No registrado' }}
                                            </p>
                                        @else
                                            <p class="mt-2 text-slate-500">Sin asignar</p>
                                        @endif
                                    </div>
                                </div>

                                {{-- ── COLUMNA DERECHA: INFORMACIÓN (65 %) ── --}}
                                <div class="flex-1 space-y-6 overflow-y-auto p-6 sm:p-7 md:max-h-[calc(90vh-80px)]">

                                    {{-- SECCIÓN 1: IDENTIFICACIÓN --}}
                                    <section class="rounded-2xl border border-slate-100 bg-slate-50 p-5">
                                        <h3 class="mb-4 text-xs font-bold uppercase tracking-wider text-red-900">
                                            Identificación
                                        </h3>
                                        <dl class="grid grid-cols-2 gap-x-6 gap-y-4 sm:grid-cols-2 lg:grid-cols-3">
                                            <div>
                                                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Tipo</dt>
                                                <dd class="mt-1 text-sm font-semibold text-slate-800">{{ $detalleEquipo->tipo_dispositivo ?: 'No registrado' }}</dd>
                                            </div>
                                            <div>
                                                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Marca</dt>
                                                <dd class="mt-1 text-sm font-semibold text-slate-800">{{ $detalleEquipo->marca ?: 'No registrado' }}</dd>
                                            </div>
                                            <div>
                                                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Modelo</dt>
                                                <dd class="mt-1 text-sm font-semibold text-slate-800">{{ $detalleEquipo->modelo ?: 'No registrado' }}</dd>
                                            </div>
                                            <div class="col-span-2 lg:col-span-3">
                                                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Número de serie</dt>
                                                <dd class="mt-1 break-all font-mono text-sm font-semibold text-slate-800">{{ $detalleEquipo->no_serie ?: 'No registrado' }}</dd>
                                            </div>
                                            <div class="col-span-2 lg:col-span-1">
                                                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Obra</dt>
                                                <dd class="mt-1 text-sm font-semibold text-slate-800">{{ $detalleEquipo->obra?->nombre ?? 'No registrado' }}</dd>
                                            </div>
                                        </dl>
                                    </section>

                                    {{-- SECCIÓN 2: ESPECIFICACIONES TÉCNICAS --}}
                                    <section class="rounded-2xl border border-slate-100 bg-slate-50 p-5">
                                        <h3 class="mb-4 text-xs font-bold uppercase tracking-wider text-red-900">
                                            Especificaciones técnicas
                                        </h3>
                                        <dl class="grid grid-cols-2 gap-x-6 gap-y-4 lg:grid-cols-3">
                                            <div>
                                                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Procesador</dt>
                                                <dd class="mt-1 text-sm font-semibold text-slate-800">{{ $detalleEquipo->procesador ?: 'No registrado' }}</dd>
                                            </div>
                                            <div>
                                                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">RAM</dt>
                                                <dd class="mt-1 text-sm font-semibold text-slate-800">{{ $detalleEquipo->ram ?: 'No registrado' }}</dd>
                                            </div>
                                            <div>
                                                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Disco duro</dt>
                                                <dd class="mt-1 text-sm font-semibold text-slate-800">{{ $detalleEquipo->hd ?: 'No registrado' }}</dd>
                                            </div>
                                            <div>
                                                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Sistema operativo</dt>
                                                <dd class="mt-1 text-sm font-semibold text-slate-800">{{ $detalleEquipo->os ?: 'No registrado' }}</dd>
                                            </div>
                                            <div>
                                                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Color</dt>
                                                <dd class="mt-1 text-sm font-semibold text-slate-800">{{ $detalleEquipo->color ?: 'No registrado' }}</dd>
                                            </div>
                                        </dl>
                                    </section>

                                    {{-- SECCIÓN 3: INFORMACIÓN ADMINISTRATIVA --}}
                                    <section class="rounded-2xl border border-slate-100 bg-slate-50 p-5">
                                        <h3 class="mb-4 text-xs font-bold uppercase tracking-wider text-red-900">
                                            Información administrativa
                                        </h3>
                                        <dl class="grid grid-cols-2 gap-x-6 gap-y-4 lg:grid-cols-3">
                                            <div>
                                                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Fecha de alta</dt>
                                                <dd class="mt-1 text-sm font-semibold text-slate-800">{{ $detalleEquipo->fecha_alta?->format('d/m/Y') ?? 'No registrado' }}</dd>
                                            </div>
                                            <div>
                                                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Coste</dt>
                                                <dd class="mt-1 text-sm font-semibold text-slate-800">
                                                    @if ($detalleEquipo->costos !== null && $detalleEquipo->costos !== '')
                                                        ${{ number_format((float) $detalleEquipo->costos, 0, '.', ',') }}
                                                    @else
                                                        No registrado
                                                    @endif
                                                </dd>
                                            </div>
                                            <div>
                                                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Estado administrativo</dt>
                                                <dd class="mt-1">
                                                    <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold ring-1 {{ $detalleEsActivo ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : 'bg-slate-100 text-slate-600 ring-slate-200' }}">
                                                        <span class="h-1.5 w-1.5 rounded-full {{ $detalleEsActivo ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                                        {{ $detalleEstadoEquipo }}
                                                    </span>
                                                </dd>
                                            </div>
                                            <div>
                                                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Incidencia patrimonial</dt>
                                                <dd class="mt-1">
                                                    <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold ring-1 {{ $detalleIncidenciaClase }}">
                                                        {{ $detalleIncidencia }}
                                                    </span>
                                                </dd>
                                            </div>
                                        </dl>
                                    </section>

                                    {{-- SECCIÓN 4: HISTORIAL DE ASIGNACIONES --}}
                                    @if ($detalleEquipo->asignaciones->isNotEmpty())
                                        <section class="rounded-2xl border border-slate-100 bg-slate-50 p-5">
                                            <h3 class="mb-4 text-xs font-bold uppercase tracking-wider text-red-900">
                                                Historial de asignaciones
                                            </h3>
                                            <ul class="space-y-2">
                                                @foreach ($detalleEquipo->asignaciones->sortByDesc('fecha_alta') as $asignacion)
                                                    @php
                                                        $esActiva = $asignacion->fecha_baja === null;
                                                    @endphp
                                                    <li class="flex flex-col gap-1 rounded-xl border {{ $esActiva ? 'border-emerald-200 bg-emerald-50' : 'border-slate-200 bg-white' }} px-4 py-3 text-sm sm:flex-row sm:items-center sm:justify-between">
                                                        <span class="font-semibold text-slate-800">
                                                            {{ $asignacion->trabajador?->nombre }}
                                                            {{ $asignacion->trabajador?->apellido_paterno }}
                                                            {{ $asignacion->trabajador?->apellido_materno }}
                                                            @if ($asignacion->trabajador?->nt)
                                                                <span class="ml-1 text-xs font-normal text-slate-500">· {{ $asignacion->trabajador->nt }}</span>
                                                            @endif
                                                        </span>
                                                        <span class="shrink-0 text-xs text-slate-500">
                                                            {{ $asignacion->fecha_alta?->format('d/m/Y') ?? '—' }}
                                                            –
                                                            @if ($esActiva)
                                                                <span class="font-semibold text-emerald-700">Activa</span>
                                                            @else
                                                                {{ $asignacion->fecha_baja?->format('d/m/Y') ?? '—' }}
                                                            @endif
                                                        </span>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </section>
                                    @else
                                        <p class="rounded-xl border border-dashed border-slate-200 px-5 py-4 text-sm text-slate-400">
                                            Este equipo no tiene asignaciones registradas.
                                        </p>
                                    @endif

                                </div>{{-- fin columna derecha --}}
                            </div>{{-- fin flex principal --}}

                        </section>
                    </div>
                @endif

            </main>

        </section>

    </div>

</div>