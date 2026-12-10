<div class="relative min-h-screen overflow-hidden bg-slate-50">
    <div aria-hidden="true" class="pointer-events-none absolute inset-0 overflow-hidden">
        <div class="absolute -right-56 -top-72 h-[560px] w-[560px] rotate-45 bg-red-950"></div>
        <div class="absolute -right-32 -top-64 h-[520px] w-[520px] rotate-45 border-2 border-red-700/20"></div>
        <div class="absolute -bottom-80 -left-64 h-[560px] w-[560px] rotate-45 bg-red-950/95"></div>
        <div class="absolute left-[42%] top-[18%] h-80 w-80 rotate-45 border border-slate-200/60"></div>
    </div>

    <div class="relative flex min-h-screen">
        <aside class="flex w-72 shrink-0 flex-col border-r border-slate-200/80 bg-white/95 shadow-xl shadow-slate-900/5 backdrop-blur-xl">
            <div class="border-b border-slate-100 px-7 py-8">
                <div class="flex items-center gap-4">
                    <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-red-900 text-xl font-black text-white shadow-lg shadow-red-900/20">
                        GC
                    </div>
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.22em] text-red-800">Grupo CAVI</p>
                        <p class="mt-1 text-sm font-semibold text-slate-900">Capital Humano</p>
                    </div>
                </div>

                <div class="mt-8">
                    <p class="text-xs font-semibold uppercase tracking-[0.25em] text-slate-400">Gerencia</p>
                    <h2 class="mt-1 text-xl font-black text-slate-950">Seguridad</h2>
                    <div class="mt-3 h-1 w-12 rounded-full bg-red-800"></div>
                </div>
            </div>

            <nav class="flex-1 space-y-1.5 px-4 py-6">
                @foreach ([
                    'inicio' => 'Inicio',
                ] as $key => $label)
                    <button
                        type="button"
                        wire:click="openSection('{{ $key }}')"
                        class="{{ $section === $key
                            ? 'flex w-full items-center gap-3 rounded-xl bg-red-900 px-4 py-3 text-left text-sm font-semibold text-white shadow-md shadow-red-900/15'
                            : 'flex w-full items-center gap-3 rounded-xl px-4 py-3 text-left text-sm font-medium text-slate-600 transition hover:bg-red-50 hover:text-red-900' }}"
                    >
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg {{ $section === $key ? 'bg-white/10' : 'bg-slate-100' }}">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 11.5 12 4l9 7.5M5 10v10h14V10M9 20v-6h6v6" />
                            </svg>
                        </span>
                        {{ $label }}
                    </button>
                @endforeach

                @can('viewAny', App\Models\Trabajador::class)
                    <p class="px-4 pb-1 pt-5 text-xs font-bold uppercase tracking-[0.18em] text-slate-400">Expedientes</p>

                    @foreach ([
                        'activos' => 'Activos',
                        'bajas' => 'Bajas',
                    ] as $key => $label)
                        <button
                            type="button"
                            wire:click="openSection('{{ $key }}')"
                            class="{{ $section === $key
                                ? 'flex w-full items-center gap-3 rounded-xl bg-red-900 px-4 py-3 text-left text-sm font-semibold text-white shadow-md shadow-red-900/15'
                                : 'flex w-full items-center gap-3 rounded-xl px-4 py-3 text-left text-sm font-medium text-slate-600 transition hover:bg-red-50 hover:text-red-900' }}"
                        >
                            <span class="flex h-8 w-8 items-center justify-center rounded-lg {{ $section === $key ? 'bg-white/10' : 'bg-slate-100' }}">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7 3h7l5 5v13H5V3h2Zm6 1v5h5M8 13h8m-8 4h8" />
                                </svg>
                            </span>
                            {{ $label }}
                        </button>
                    @endforeach
                @endcan

                @if ($canViewEppAssignments || $canViewEquipmentCatalog || $canCreateEppAssignment)
                    <button
                        type="button"
                        wire:click="openSection('epp')"
                        class="{{ $section === 'epp'
                            ? 'flex w-full items-center gap-3 rounded-xl bg-red-900 px-4 py-3 text-left text-sm font-semibold text-white shadow-md shadow-red-900/15'
                            : 'flex w-full items-center gap-3 rounded-xl px-4 py-3 text-left text-sm font-medium text-slate-600 transition hover:bg-red-50 hover:text-red-900' }}"
                    >
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg {{ $section === 'epp' ? 'bg-white/10' : 'bg-slate-100' }}">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 3 4 7v5c0 5 3.4 8 8 9 4.6-1 8-4 8-9V7l-8-4Zm-3 9 2 2 4-4" />
                            </svg>
                        </span>
                        EPP
                    </button>
                @endif

                @if (($canViewInventory && $canViewEquipmentCatalog) || ($canViewEppAssignments && $canViewEquipmentCatalog && $canViewWorkers) || $canViewWorkerSizes)
                    <button
                        type="button"
                        wire:click="openSection('reportes')"
                        class="{{ $section === 'reportes'
                            ? 'flex w-full items-center gap-3 rounded-xl bg-red-900 px-4 py-3 text-left text-sm font-semibold text-white shadow-md shadow-red-900/15'
                            : 'flex w-full items-center gap-3 rounded-xl px-4 py-3 text-left text-sm font-medium text-slate-600 transition hover:bg-red-50 hover:text-red-900' }}"
                    >
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg {{ $section === 'reportes' ? 'bg-white/10' : 'bg-slate-100' }}">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5 4h14v16H5zM8 8h8M8 12h8m-8 4h5" />
                            </svg>
                        </span>
                        Reportes
                    </button>
                @endif
            </nav>

            <div class="border-t border-slate-100 p-4">
                <div class="rounded-2xl bg-slate-50 p-4">
                    <p class="truncate text-sm font-semibold text-slate-900">{{ auth()->user()->name }}</p>
                    <p class="mt-1 text-xs text-slate-500">{{ auth()->user()->tipoUsuario?->nombre ?? 'Sin tipo' }}</p>
                    <form method="POST" action="{{ route('logout') }}" class="mt-4">
                        @csrf
                        <button type="submit" class="w-full rounded-lg border border-red-100 bg-red-50 px-3 py-2 text-sm font-semibold text-red-800 hover:bg-red-100">Cerrar sesión</button>
                    </form>
                </div>
            </div>
        </aside>

        <section class="relative min-w-0 flex-1">
            <header class="border-b border-slate-200/80 bg-white/80 px-10 py-5 backdrop-blur-xl">
                <p class="text-xs font-bold uppercase tracking-[0.23em] text-red-800">Sistema de Información</p>
                <p class="mt-1 text-sm font-medium text-slate-500">Seguridad</p>
            </header>

            <main class="space-y-6 px-10 py-8">
                @if (session('status'))
                    <div role="status" class="rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-800">{{ session('status') }}</div>
                @endif
                @if (session('error'))
                    <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800">{{ session('error') }}</div>
                @endif

                @if ($section === 'reportes')
                    <livewire:reportes.generador />
                @endif

                @if ($section === 'inicio')
                    <div>
                        <h1 class="text-3xl font-black text-slate-950">Inicio</h1>
                        <p class="mt-2 text-sm text-slate-600">Estado laboral y equipo de protección registrado.</p>
                    </div>

                    <div class="grid grid-cols-3 gap-5">
                        @if ($activeCount !== null)
                            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
                                <p class="text-xs font-bold uppercase tracking-[0.18em] text-slate-400">Trabajadores activos</p>
                                <p class="mt-3 text-3xl font-black text-slate-950">{{ number_format($activeCount) }}</p>
                            </div>
                            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
                                <p class="text-xs font-bold uppercase tracking-[0.18em] text-slate-400">Bajas registradas</p>
                                <p class="mt-3 text-3xl font-black text-slate-950">{{ number_format($terminatedCount) }}</p>
                            </div>
                        @endif
                        @if ($eppAssignmentCount !== null)
                            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
                                <p class="text-xs font-bold uppercase tracking-[0.18em] text-slate-400">Asignaciones EPP registradas</p>
                                <p class="mt-3 text-3xl font-black text-slate-950">{{ number_format($eppAssignmentCount) }}</p>
                            </div>
                        @endif
                    </div>

                    @if ($canViewWorkers)
                        <div class="grid grid-cols-2 gap-6">
                            <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                                <div class="flex items-center justify-between border-b border-slate-100 px-6 py-5">
                                    <div>
                                        <h2 class="text-lg font-black text-slate-950">Altas recientes</h2>
                                        <p class="mt-1 text-sm text-slate-500">Inicios laborales de los historiales vigentes.</p>
                                    </div>
                                    <button type="button" wire:click="openSection('activos')" class="text-sm font-bold text-red-800 hover:text-red-950">Activos</button>
                                </div>
                                <div class="divide-y divide-slate-100">
                                    @forelse ($recentHires as $history)
                                        <div class="flex items-center justify-between gap-4 px-6 py-4">
                                            <div class="min-w-0">
                                                <p class="truncate text-sm font-semibold text-slate-900">
                                                    {{ $history->trabajador?->nombre }} {{ $history->trabajador?->apellido_paterno }} {{ $history->trabajador?->apellido_materno }}
                                                </p>
                                                <p class="mt-1 text-xs text-slate-500">{{ $history->trabajador?->nt }} · {{ $history->obra?->nombre ?? 'Sin obra' }}</p>
                                            </div>
                                            <div class="shrink-0 text-right">
                                                <p class="text-xs font-semibold text-slate-600">{{ $history->fecha_inicio?->format('d/m/Y') }}</p>
                                                @if ($history->trabajador && auth()->user()->can('view', $history->trabajador))
                                                    <a href="{{ route('trabajadores.expediente', $history->trabajador) }}" class="mt-1 inline-block text-xs font-bold text-red-800 hover:text-red-950">Expediente</a>
                                                @endif
                                            </div>
                                        </div>
                                    @empty
                                        <p class="px-6 py-8 text-sm text-slate-500">No hay inicios laborales vigentes registrados.</p>
                                    @endforelse
                                </div>
                            </section>

                            <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                                <div class="flex items-center justify-between border-b border-slate-100 px-6 py-5">
                                    <div>
                                        <h2 class="text-lg font-black text-slate-950">Bajas recientes</h2>
                                        <p class="mt-1 text-sm text-slate-500">Último historial laboral por trabajador.</p>
                                    </div>
                                    <button type="button" wire:click="openSection('bajas')" class="text-sm font-bold text-red-800 hover:text-red-950">Bajas</button>
                                </div>
                                <div class="divide-y divide-slate-100">
                                    @forelse ($recentTerminations as $history)
                                        <div class="flex items-center justify-between gap-4 px-6 py-4">
                                            <div class="min-w-0">
                                                <p class="truncate text-sm font-semibold text-slate-900">
                                                    {{ $history->trabajador?->nombre }} {{ $history->trabajador?->apellido_paterno }} {{ $history->trabajador?->apellido_materno }}
                                                </p>
                                                <p class="mt-1 text-xs text-slate-500">{{ $history->trabajador?->nt }} · {{ $history->obra?->nombre ?? 'Sin obra' }}</p>
                                            </div>
                                            <div class="shrink-0 text-right">
                                                <p class="text-xs font-semibold text-slate-600">{{ $history->fecha_fin?->format('d/m/Y') ?? 'Sin fecha de baja' }}</p>
                                                @if ($history->trabajador && auth()->user()->can('view', $history->trabajador))
                                                    <a href="{{ route('trabajadores.expediente', $history->trabajador) }}" class="mt-1 inline-block text-xs font-bold text-red-800 hover:text-red-950">Expediente</a>
                                                @endif
                                            </div>
                                        </div>
                                    @empty
                                        <p class="px-6 py-8 text-sm text-slate-500">No hay bajas registradas.</p>
                                    @endforelse
                                </div>
                            </section>
                        </div>
                    @endif
                @endif

                @if ($section === 'activos' && $activeWorkers)
                    <div class="flex items-end justify-between">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-[0.2em] text-red-800">Expedientes</p>
                            <h1 class="mt-1 text-3xl font-black text-slate-950">Trabajadores activos</h1>
                        </div>
                        <label class="flex items-center gap-3 text-sm font-medium text-slate-600">
                            Mostrar
                            <select wire:model.live="perPage" class="rounded-lg border-slate-200 bg-white px-3 py-2 text-sm">
                                <option value="10">10</option><option value="25">25</option><option value="50">50</option><option value="100">100</option>
                            </select>
                        </label>
                    </div>

                    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                        <div class="border-b border-slate-100 p-5">
                            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Buscar nombre, NT, NSS, CURP u obra" class="w-full max-w-xl rounded-xl border-slate-200 bg-slate-50 px-4 py-3 text-sm focus:border-red-800 focus:ring-red-800">
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                                    <tr><th class="px-5 py-4">#</th><th class="px-5 py-4">Nombre</th><th class="px-5 py-4">NT</th><th class="px-5 py-4">NSS</th><th class="px-5 py-4">Obra actual</th><th class="px-5 py-4">Puesto actual</th><th class="px-5 py-4">Disponibilidad</th><th class="px-5 py-4">Acciones</th></tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @forelse ($activeWorkers as $history)
                                        <tr wire:key="active-history-{{ $history->id }}" class="hover:bg-slate-50/70">
                                            <td class="px-5 py-4 text-slate-500">{{ $activeWorkers->firstItem() + $loop->index }}</td>
                                            <td class="px-5 py-4 font-semibold text-slate-900">{{ $history->trabajador?->nombre }} {{ $history->trabajador?->apellido_paterno }} {{ $history->trabajador?->apellido_materno }}</td>
                                            <td class="px-5 py-4">{{ $history->trabajador?->nt }}</td>
                                            <td class="px-5 py-4">{{ $history->trabajador?->nss ?? '—' }}</td>
                                            <td class="px-5 py-4">{{ $history->obra?->nombre ?? '—' }}</td>
                                            <td class="px-5 py-4">{{ $history->puesto?->nombre ?? '—' }}</td>
                                            <td class="px-5 py-4">
                                                @if ($history->trabajador?->disponibilidadLaboral() === 'Incapacitado')
                                                    <span class="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-bold text-amber-900">Incapacitado</span>
                                                    <p class="mt-1 text-xs font-semibold text-amber-900">Trabajador con incapacidad vigente.</p>
                                                @else
                                                    <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-bold text-emerald-800">Disponible</span>
                                                @endif
                                            </td>
                                            <td class="px-5 py-4">
                                                @if ($history->trabajador && auth()->user()->can('view', $history->trabajador))
                                                    <a href="{{ route('trabajadores.expediente', $history->trabajador) }}" class="inline-flex rounded-lg bg-red-900 px-3 py-2 text-xs font-bold text-white hover:bg-red-950">Abrir expediente</a>
                                                @else
                                                    <span class="text-xs text-slate-400">Sin acceso</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="8" class="px-5 py-12 text-center text-sm text-slate-500">No hay trabajadores activos para mostrar.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <div class="border-t border-slate-100 px-5 py-4">{{ $activeWorkers->links() }}</div>
                    </section>
                @endif

                @if ($section === 'bajas' && $terminatedWorkers)
                    <div class="flex items-end justify-between">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-[0.2em] text-red-800">Expedientes</p>
                            <h1 class="mt-1 text-3xl font-black text-slate-950">Expedientes de bajas</h1>
                        </div>
                        <label class="flex items-center gap-3 text-sm font-medium text-slate-600">
                            Mostrar
                            <select wire:model.live="perPage" class="rounded-lg border-slate-200 bg-white px-3 py-2 text-sm">
                                <option value="10">10</option><option value="25">25</option><option value="50">50</option><option value="100">100</option>
                            </select>
                        </label>
                    </div>

                    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                        <div class="border-b border-slate-100 p-5">
                            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Buscar nombre, NT, NSS, CURP u obra" class="w-full max-w-xl rounded-xl border-slate-200 bg-slate-50 px-4 py-3 text-sm focus:border-red-800 focus:ring-red-800">
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                                    <tr><th class="px-5 py-4">#</th><th class="px-5 py-4">Nombre</th><th class="px-5 py-4">NT</th><th class="px-5 py-4">NSS</th><th class="px-5 py-4">Última obra</th><th class="px-5 py-4">Último puesto</th><th class="px-5 py-4">Fecha de baja</th><th class="px-5 py-4">Acciones</th></tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @forelse ($terminatedWorkers as $history)
                                        <tr wire:key="terminated-history-{{ $history->id }}" class="hover:bg-slate-50/70">
                                            <td class="px-5 py-4 text-slate-500">{{ $terminatedWorkers->firstItem() + $loop->index }}</td>
                                            <td class="px-5 py-4 font-semibold text-slate-900">{{ $history->trabajador?->nombre }} {{ $history->trabajador?->apellido_paterno }} {{ $history->trabajador?->apellido_materno }}</td>
                                            <td class="px-5 py-4">{{ $history->trabajador?->nt }}</td>
                                            <td class="px-5 py-4">{{ $history->trabajador?->nss ?? '—' }}</td>
                                            <td class="px-5 py-4">{{ $history->obra?->nombre ?? '—' }}</td>
                                            <td class="px-5 py-4">{{ $history->puesto?->nombre ?? '—' }}</td>
                                            <td class="px-5 py-4">{{ $history->fecha_fin?->format('d/m/Y') ?? '—' }}</td>
                                            <td class="px-5 py-4">
                                                @if ($history->trabajador && auth()->user()->can('view', $history->trabajador))
                                                    <a href="{{ route('trabajadores.expediente', $history->trabajador) }}" class="inline-flex rounded-lg bg-red-900 px-3 py-2 text-xs font-bold text-white hover:bg-red-950">Abrir expediente</a>
                                                @else
                                                    <span class="text-xs text-slate-400">Sin acceso</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="8" class="px-5 py-12 text-center text-sm text-slate-500">No hay bajas para mostrar.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <div class="border-t border-slate-100 px-5 py-4">{{ $terminatedWorkers->links() }}</div>
                    </section>
                @endif

                @if ($section === 'epp')
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.2em] text-red-800">Protección personal</p>
                        <h1 class="mt-1 text-3xl font-black text-slate-950">EPP</h1>
                    </div>

                    <nav class="flex flex-wrap gap-2" aria-label="Secciones de EPP">
                        @if ($canViewEquipmentCatalog)
                            <button type="button" wire:click="openEppTab('catalogo')" class="rounded-xl px-4 py-2 text-sm font-bold {{ $eppTab === 'catalogo' ? 'bg-red-900 text-white' : 'border border-slate-200 bg-white text-slate-700 hover:bg-red-50' }}">Catálogo EPP</button>
                        @endif
                        @if ($canViewInventory && $canViewEquipmentCatalog)
                            <button type="button" wire:click="openEppTab('inventario')" class="rounded-xl px-4 py-2 text-sm font-bold {{ $eppTab === 'inventario' ? 'bg-red-900 text-white' : 'border border-slate-200 bg-white text-slate-700 hover:bg-red-50' }}">Inventario</button>
                        @endif
                        @if ($canViewWorkerSizes)
                            <button type="button" wire:click="openEppTab('tallas')" class="rounded-xl px-4 py-2 text-sm font-bold {{ $eppTab === 'tallas' ? 'bg-red-900 text-white' : 'border border-slate-200 bg-white text-slate-700 hover:bg-red-50' }}">Tallas de trabajadores</button>
                        @endif
                        @if ($canCreateEppAssignment)
                            <button type="button" wire:click="beginAssignment" class="rounded-xl px-4 py-2 text-sm font-bold {{ $eppTab === 'asignar' ? 'bg-red-900 text-white' : 'border border-slate-200 bg-white text-slate-700 hover:bg-red-50' }}">Asignar EPP</button>
                        @endif
                        @if ($canViewEppAssignments)
                            <button type="button" wire:click="openEppTab('asignaciones')" class="rounded-xl px-4 py-2 text-sm font-bold {{ $eppTab === 'asignaciones' ? 'bg-red-900 text-white' : 'border border-slate-200 bg-white text-slate-700 hover:bg-red-50' }}">Asignaciones</button>
                        @endif
                    </nav>

                    @if ($eppTab === 'asignar' && $canUseAssignmentForm)
                        <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm">
                            <div class="mb-6">
                                <h2 class="text-lg font-black text-slate-950">Asignar EPP</h2>
                                <p class="mt-1 text-sm text-slate-500">Cada entrega registra una pieza nueva y conserva las entregas anteriores.</p>
                            </div>

                            <div class="grid gap-6 lg:grid-cols-2">
                                <div>
                                    <label for="worker-search" class="text-sm font-bold text-slate-700">Buscar trabajador</label>
                                    <input id="worker-search" type="search" wire:model.live.debounce.300ms="workerSearch" placeholder="NT, nombre, apellidos o CURP" class="mt-2 w-full rounded-xl border-slate-300 text-sm focus:border-red-800 focus:ring-red-800">
                                    @error('assignmentWorkerId') <p class="mt-2 text-sm font-semibold text-red-700">{{ $message }}</p> @enderror

                                    @if ($selectedWorkerHistory)
                                        <div class="mt-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4">
                                            <p class="text-xs font-bold uppercase tracking-wide text-emerald-800">Trabajador seleccionado</p>
                                            <p class="mt-1 font-bold text-slate-900">
                                                {{ $selectedWorkerHistory->trabajador?->nombre }} {{ $selectedWorkerHistory->trabajador?->apellido_paterno }} {{ $selectedWorkerHistory->trabajador?->apellido_materno }}
                                            </p>
                                            <p class="mt-1 text-xs text-slate-600">NT {{ $selectedWorkerHistory->trabajador?->nt }}</p>
                                            <p class="mt-1 text-xs text-slate-600">
                                                Puesto: {{ $selectedWorkerHistory->puesto?->nombre ?? '—' }} ·
                                                Departamento: {{ $selectedWorkerHistory->departamento?->nombre ?? '—' }} ·
                                                Obra: {{ $selectedWorkerHistory->obra?->nombre ?? '—' }}
                                            </p>
                                            @if ($selectedWorkerHistory->trabajador?->disponibilidadLaboral() === 'Incapacitado')
                                                <p role="status" class="mt-3 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm font-bold text-amber-900">Trabajador con incapacidad vigente.</p>
                                            @endif
                                            @php($workerSizes = $selectedWorkerHistory->trabajador?->datosEppTr)
                                            @if ($workerSizes && collect([
                                                $workerSizes->talla_camisa,
                                                $workerSizes->talla_pantalon,
                                                $workerSizes->talla_zapatos,
                                                $workerSizes->talla_guantes,
                                                $workerSizes->talla_overol,
                                                $workerSizes->talla_chaleco,
                                            ])->contains(fn ($size) => filled($size)))
                                                <p class="mt-4 text-xs font-bold uppercase tracking-wide text-emerald-800">Tallas EPP</p>
                                                <p class="mt-1 text-sm text-slate-700">
                                                    Camisa: {{ $workerSizes->talla_camisa ?: '—' }} ·
                                                    Pantalón: {{ $workerSizes->talla_pantalon ?: '—' }} ·
                                                    Calzado: {{ $workerSizes->talla_zapatos ?: '—' }} ·
                                                    Guantes: {{ $workerSizes->talla_guantes ?: '—' }} ·
                                                    Overol: {{ $workerSizes->talla_overol ?: '—' }} ·
                                                    Chaleco: {{ $workerSizes->talla_chaleco ?: '—' }}
                                                </p>
                                            @else
                                                <p class="mt-4 text-sm font-semibold text-amber-800">Tallas EPP pendientes de registrar.</p>
                                            @endif
                                            @if ($canManageWorkerSizes && auth()->user()->can($workerSizes ? 'update' : 'create', $workerSizes ?? \App\Models\DatosEppTr::class))
                                                <button type="button" wire:click="selectSizeWorker({{ $selectedWorkerHistory->trabajador_id }})" class="mt-3 text-xs font-bold text-red-800 hover:text-red-950">
                                                    {{ $workerSizes ? 'Editar tallas' : 'Registrar tallas' }}
                                                </button>
                                            @endif
                                        </div>
                                    @endif

                                    <div class="mt-3 max-h-80 space-y-2 overflow-y-auto">
                                        @forelse ($eligibleWorkers as $history)
                                            <div wire:key="eligible-epp-worker-{{ $history->trabajador_id }}" class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 p-3">
                                                <div class="min-w-0">
                                                    <p class="truncate text-sm font-bold text-slate-900">
                                                        NT {{ $history->trabajador?->nt }} ·
                                                        {{ $history->trabajador?->nombre }} {{ $history->trabajador?->apellido_paterno }} {{ $history->trabajador?->apellido_materno }}
                                                    </p>
                                                    <p class="mt-1 truncate text-xs text-slate-500">
                                                        {{ $history->puesto?->nombre ?? 'Sin puesto' }} ·
                                                        {{ $history->departamento?->nombre ?? 'Sin departamento' }} ·
                                                        {{ $history->obra?->nombre ?? 'Sin obra' }}
                                                    </p>
                                                </div>
                                                <button type="button" wire:click="selectAssignmentWorker({{ $history->trabajador_id }})" class="shrink-0 rounded-lg bg-red-50 px-3 py-2 text-xs font-bold text-red-900 hover:bg-red-100">
                                                    {{ $assignmentWorkerId === $history->trabajador_id ? 'Seleccionado' : 'Seleccionar' }}
                                                </button>
                                            </div>
                                        @empty
                                            <p class="rounded-xl border border-dashed border-slate-300 bg-slate-50 p-4 text-sm text-slate-500">No hay trabajadores vigentes que coincidan con la búsqueda.</p>
                                        @endforelse
                                    </div>
                                </div>

                                <div>
                                    <label for="equipment-select" class="text-sm font-bold text-slate-700">EPP</label>
                                    <select id="equipment-select" wire:model.live="assignmentEquipmentId" class="mt-2 w-full rounded-xl border-slate-300 text-sm focus:border-red-800 focus:ring-red-800">
                                        <option value="">Selecciona un EPP existente</option>
                                        @foreach ($equipmentOptions as $equipment)
                                            <option value="{{ $equipment->id }}">
                                                {{ $equipment->tipo_epp }} · {{ $tallaLabels[$equipment->talla_requerida] ?? $equipment->talla_requerida }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('assignmentEquipmentId') <p class="mt-2 text-sm font-semibold text-red-700">{{ $message }}</p> @enderror
                                    @if ($selectedEquipment)
                                        <p class="mt-2 text-sm text-slate-600">Talla requerida: {{ $tallaLabels[$selectedEquipment->talla_requerida] ?? $selectedEquipment->talla_requerida }}</p>
                                        @if ($selectedEquipment->talla_requerida !== 'ninguna')
                                            <p class="mt-2 text-sm font-semibold text-red-800">Talla sugerida: {{ $suggestedSize ?: 'No registrada' }}</p>
                                        @endif
                                        <label for="inventory-select" class="mt-4 block text-sm font-bold text-slate-700">Talla y existencia</label>
                                        <select id="inventory-select" wire:model="assignmentInventoryId" class="mt-2 w-full rounded-xl border-slate-300 text-sm focus:border-red-800 focus:ring-red-800">
                                            <option value="">Selecciona una variante disponible</option>
                                            @foreach ($selectedEquipment->inventarios as $inventory)
                                                <option value="{{ $inventory->id }}">
                                                    {{ $inventory->talla ?? 'Sin talla' }} · Existencia {{ $inventory->existencia }}
                                                </option>
                                            @endforeach
                                        </select>
                                        @error('assignmentInventoryId') <p class="mt-2 text-sm font-semibold text-red-700">{{ $message }}</p> @enderror
                                        @if ($selectedInventory)
                                            <p class="mt-3 rounded-xl bg-slate-50 p-3 text-sm text-slate-700">La entrega registra una pieza. La talla personal no se modifica.</p>
                                        @endif
                                    @else
                                        <p class="mt-3 text-sm text-slate-500">No hay EPP activo con existencias configuradas.</p>
                                    @endif
                                </div>
                            </div>

                            <div class="mt-6 flex justify-end gap-3">
                                @if ($canViewEppAssignments)
                                    <button type="button" wire:click="openEppTab('asignaciones')" class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-bold text-slate-700 hover:bg-slate-50">Cancelar</button>
                                @endif
                                <button type="button" wire:click="saveAssignment" @disabled(! $selectedInventory) class="rounded-xl bg-red-900 px-5 py-2.5 text-sm font-bold text-white shadow-sm hover:bg-red-950 disabled:cursor-not-allowed disabled:opacity-50">
                                    Registrar entrega
                                </button>
                            </div>
                        </section>
                    @endif

                    @if ($eppTab === 'tallas' && $canViewWorkerSizes && $sizeWorkers)
                        <section class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_24rem]">
                            <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                                <div class="border-b border-slate-100 p-5">
                                    <label for="size-worker-search" class="text-sm font-bold text-slate-700">Buscar trabajador</label>
                                    <input id="size-worker-search" type="search" wire:model.live.debounce.300ms="sizeWorkerSearch" placeholder="NT, nombre, apellidos o CURP" class="mt-2 w-full rounded-xl border-slate-300 text-sm focus:border-red-800 focus:ring-red-800">
                                </div>
                                <div class="divide-y divide-slate-100">
                                    @forelse ($sizeWorkers as $worker)
                                        @php($workerProfile = $worker->datosEppTr)
                                        <div wire:key="size-worker-{{ $worker->id }}" class="flex items-center justify-between gap-4 px-5 py-4">
                                            <div>
                                                <p class="font-semibold text-slate-900">{{ $worker->nombre }} {{ $worker->apellido_paterno }} {{ $worker->apellido_materno }}</p>
                                                <p class="mt-1 text-xs text-slate-500">NT {{ $worker->nt }} · Camisa {{ $workerProfile?->talla_camisa ?: '—' }} · Pantalón {{ $workerProfile?->talla_pantalon ?: '—' }} · Calzado {{ $workerProfile?->talla_zapatos ?: '—' }} · Guantes {{ $workerProfile?->talla_guantes ?: '—' }}</p>
                                            </div>
                                            @if (auth()->user()->can($workerProfile ? 'update' : 'create', $workerProfile ?? \App\Models\DatosEppTr::class))
                                                <button type="button" wire:click="selectSizeWorker({{ $worker->id }})" class="rounded-lg bg-red-50 px-3 py-2 text-xs font-bold text-red-900 hover:bg-red-100">
                                                    {{ $workerProfile ? 'Editar tallas' : 'Registrar tallas' }}
                                                </button>
                                            @endif
                                        </div>
                                    @empty
                                        <p class="px-5 py-8 text-sm text-slate-500">No se encontraron trabajadores.</p>
                                    @endforelse
                                </div>
                                <div class="border-t border-slate-100 px-5 py-4">{{ $sizeWorkers->links() }}</div>
                            </div>

                            @if ($selectedSizeWorker)
                                <form wire:submit="saveWorkerSizes" class="h-fit space-y-4 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
                                    <div>
                                        <p class="text-xs font-bold uppercase tracking-wide text-red-800">Tallas del trabajador</p>
                                        <h2 class="mt-1 font-black text-slate-950">{{ $selectedSizeWorker->nombre }} {{ $selectedSizeWorker->apellido_paterno }} {{ $selectedSizeWorker->apellido_materno }}</h2>
                                        <p class="mt-1 text-xs text-slate-500">NT {{ $selectedSizeWorker->nt }}</p>
                                    </div>
                                    @foreach ([
                                        'talla_camisa' => 'Camisa',
                                        'talla_pantalon' => 'Pantalón',
                                        'talla_zapatos' => 'Calzado',
                                        'talla_guantes' => 'Guantes',
                                        'talla_overol' => 'Overol',
                                        'talla_chaleco' => 'Chaleco',
                                    ] as $field => $label)
                                        <label class="block text-sm font-semibold text-slate-700">
                                            {{ $label }}
                                            <input type="text" maxlength="5" wire:model="sizeForm.{{ $field }}" class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-red-800 focus:ring-red-800">
                                            @error('sizeForm.'.$field)<span class="mt-1 block text-xs text-red-700">{{ $message }}</span>@enderror
                                        </label>
                                    @endforeach
                                    <button type="submit" class="w-full rounded-xl bg-red-900 px-4 py-2.5 text-sm font-bold text-white hover:bg-red-950">Guardar tallas</button>
                                </form>
                            @endif
                        </section>
                    @endif

                    @if ($eppTab === 'asignaciones' && $canViewEppAssignments && $eppAssignments)
                        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                            <div class="border-b border-slate-100 px-6 py-5">
                                <h2 class="text-lg font-black text-slate-950">Asignaciones registradas</h2>
                                <p class="mt-1 text-sm text-slate-500">Cada fila representa una entrega; las asignaciones históricas no se editan ni eliminan.</p>
                                <input type="search" wire:model.live.debounce.300ms="search" placeholder="Buscar por trabajador, NT o EPP" class="mt-4 w-full max-w-xl rounded-xl border-slate-300 text-sm focus:border-red-800 focus:ring-red-800">
                            </div>
                            <div class="overflow-x-auto">
                                <table class="w-full text-left text-sm">
                                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                                        <tr><th class="px-5 py-4">Trabajador</th><th class="px-5 py-4">NT</th><th class="px-5 py-4">EPP</th><th class="px-5 py-4">Talla</th><th class="px-5 py-4">Fecha de entrega</th><th class="px-5 py-4">Acciones</th></tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @forelse ($eppAssignments as $assignment)
                                            <tr wire:key="epp-assignment-{{ $assignment->id }}">
                                                <td class="px-5 py-4 font-semibold text-slate-900">{{ $canViewWorkers ? trim(($assignment->trabajador?->nombre ?? '').' '.($assignment->trabajador?->apellido_paterno ?? '').' '.($assignment->trabajador?->apellido_materno ?? '')) : 'Restringido' }}</td>
                                                <td class="px-5 py-4">{{ $canViewWorkers ? ($assignment->trabajador?->nt ?? '—') : '—' }}</td>
                                                <td class="px-5 py-4 font-semibold text-slate-800">{{ $assignment->equipoSeguridad?->tipo_epp ?? '—' }}</td>
                                                <td class="px-5 py-4">{{ $assignment->inventarioEpp?->talla ?? '—' }}</td>
                                                <td class="px-5 py-4">{{ $assignment->created_at?->format('d/m/Y H:i') ?? '—' }}</td>
                                                <td class="px-5 py-4">
                                                    @if ($assignment->trabajador && auth()->user()->can('view', $assignment->trabajador))
                                                        <a href="{{ route('trabajadores.expediente', ['trabajador' => $assignment->trabajador, 'seccion' => 'epp-asignado', 'origen' => 'seguridad']) }}" class="text-xs font-bold text-red-800 hover:text-red-950">Abrir expediente</a>
                                                    @elseif ($canViewWorkers)
                                                        <span class="text-xs text-slate-400">Sin acceso</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="6" class="px-5 py-10 text-center text-sm text-slate-500">No hay asignaciones registradas.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                            <div class="border-t border-slate-100 px-5 py-4">{{ $eppAssignments->links() }}</div>
                        </section>
                    @endif

                    @if ($eppTab === 'catalogo' && $canViewEquipmentCatalog && $equipmentCatalog)
                        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-5">
                                <div>
                                    <h2 class="text-lg font-black text-slate-950">Catálogo EPP</h2>
                                    <p class="mt-1 text-sm text-slate-500">Las tallas disponibles y las existencias se administran en Inventario.</p>
                                </div>
                                @if ($canCreateEquipment)
                                    <button type="button" wire:click="beginCatalogEntry" class="rounded-xl bg-red-900 px-4 py-2.5 text-sm font-bold text-white hover:bg-red-950">Agregar EPP</button>
                                @endif
                            </div>
                            @if ($showCatalogForm && ($canCreateEquipment || $canUpdateEquipment))
                                <form wire:submit="saveCatalogEntry" class="grid gap-4 border-b border-slate-100 p-6 sm:grid-cols-2 lg:grid-cols-4">
                                    <label class="text-sm font-semibold text-slate-700">Nombre / tipo
                                        <input wire:model="catalogForm.tipo_epp" maxlength="25" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                                        @error('catalogForm.tipo_epp')<span class="text-xs text-red-700">{{ $message }}</span>@enderror
                                    </label>
                                    <label class="text-sm font-semibold text-slate-700">Requiere talla
                                        <select wire:model="catalogForm.talla_requerida" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                                            <option value="">Selecciona...</option>
                                            <option value="ninguna">No requiere talla</option>
                                            <option value="zapatos">Calzado</option>
                                            <option value="overol">Overol</option>
                                            <option value="camisa">Camisa</option>
                                            <option value="pantalon">Pantalón</option>
                                            <option value="chaleco">Chaleco</option>
                                            <option value="guantes">Guantes</option>
                                        </select>
                                        @error('catalogForm.talla_requerida')<span class="text-xs text-red-700">{{ $message }}</span>@enderror
                                    </label>
                                    @foreach ([
                                        'talla_zapatos' => 'Talla zapatos (campo existente)',
                                        'talla_overol' => 'Talla overol (campo existente)',
                                        'talla_camisa' => 'Talla camisa (campo existente)',
                                        'talla_pantalon' => 'Talla pantalón (campo existente)',
                                        'talla_chaleco' => 'Talla chaleco (campo existente)',
                                    ] as $field => $label)
                                        <label class="text-sm font-semibold text-slate-700">{{ $label }}
                                            <input wire:model="catalogForm.{{ $field }}" maxlength="5" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                                            @error('catalogForm.'.$field)<span class="text-xs text-red-700">{{ $message }}</span>@enderror
                                        </label>
                                    @endforeach
                                    <label class="text-sm font-semibold text-slate-700">Fecha registrada
                                        <input type="date" wire:model="catalogForm.fecha" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                                        @error('catalogForm.fecha')<span class="text-xs text-red-700">{{ $message }}</span>@enderror
                                    </label>
                                    <div class="flex items-end justify-end gap-2 sm:col-span-2 lg:col-span-4">
                                        <button type="button" wire:click="cancelCatalogEntry" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">Cancelar</button>
                                        <button type="submit" class="rounded-lg bg-red-900 px-4 py-2 text-sm font-bold text-white">Guardar catálogo</button>
                                    </div>
                                </form>
                            @endif
                            <div class="overflow-x-auto">
                                <table class="w-full text-left text-sm">
                                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                                        <tr><th class="px-5 py-4">EPP</th><th class="px-5 py-4">Talla requerida</th><th class="px-5 py-4">Estado</th><th class="px-5 py-4">Existencia total</th><th class="px-5 py-4">Fecha registrada</th><th class="px-5 py-4">Acciones</th></tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @forelse ($equipmentCatalog as $equipment)
                                            <tr wire:key="safety-equipment-{{ $equipment->id }}">
                                                <td class="px-5 py-4 font-semibold text-slate-900">{{ $equipment->tipo_epp }}</td>
                                                <td class="px-5 py-4">{{ $tallaLabels[$equipment->talla_requerida] ?? 'Sin configurar' }}</td>
                                                <td class="px-5 py-4">{{ $equipment->activo ? 'Activo' : 'Inactivo' }}</td>
                                                <td class="px-5 py-4">{{ $equipment->inventarios_sum_existencia ?? 0 }}</td>
                                                <td class="px-5 py-4">{{ $equipment->fecha?->format('d/m/Y') }}</td>
                                                <td class="space-x-2 px-5 py-4">
                                                    @if ($canUpdateEquipment)
                                                        <button type="button" wire:click="editCatalogEntry({{ $equipment->id }})" class="text-xs font-bold text-slate-700 hover:text-red-900">Editar</button>
                                                    @endif
                                                    @if ($canDeleteEquipment)
                                                        <button type="button" wire:click="deleteEquipment({{ $equipment->id }})" wire:confirm="¿Eliminar este EPP?" class="text-xs font-bold text-red-700">Eliminar</button>
                                                    @endif
                                                </td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="6" class="px-5 py-10 text-center text-sm text-slate-500">No hay EPP catalogado.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                            <div class="border-t border-slate-100 px-5 py-4">{{ $equipmentCatalog->links() }}</div>
                        </section>
                    @endif

                    @if ($eppTab === 'inventario' && $canViewInventory && $inventoryRecords)
                        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-5">
                                <div>
                                    <h2 class="text-lg font-black text-slate-950">Inventario por talla</h2>
                                    <p class="mt-1 text-sm text-slate-500">Cada asignación consume una pieza del registro de inventario.</p>
                                </div>
                                @if ($canManageInventory && $canViewEquipmentCatalog)
                                    <button type="button" wire:click="beginInventoryRecord" class="rounded-xl bg-red-900 px-4 py-2.5 text-sm font-bold text-white hover:bg-red-950">Registrar existencias</button>
                                @endif
                            </div>
                            @if ($showInventoryForm && $canManageInventory && $canViewEquipmentCatalog)
                                <form wire:submit="saveInventoryRecord" class="grid gap-4 border-b border-slate-100 p-6 sm:grid-cols-3">
                                    <label class="text-sm font-semibold text-slate-700">EPP
                                        <select wire:model="inventoryForm.equipo_seguridad_id" @disabled($editingInventoryId) class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                                            <option value="">Selecciona...</option>
                                            @foreach ($inventoryEquipmentOptions as $equipment)
                                                <option value="{{ $equipment->id }}">                                                {{ $equipment->tipo_epp }} · {{ $tallaLabels[$equipment->talla_requerida] ?? $equipment->talla_requerida }}</option>
                                            @endforeach
                                        </select>
                                        @error('inventoryForm.equipo_seguridad_id')<span class="text-xs text-red-700">{{ $message }}</span>@enderror
                                    </label>
                                    <label class="text-sm font-semibold text-slate-700">Talla
                                        <input wire:model="inventoryForm.talla" maxlength="5" @disabled($editingInventoryId) placeholder="Según formato de la empresa" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                                        @error('inventoryForm.talla')<span class="text-xs text-red-700">{{ $message }}</span>@enderror
                                    </label>
                                    <label class="text-sm font-semibold text-slate-700">Existencia
                                        <input type="number" min="0" step="1" wire:model="inventoryForm.existencia" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                                        @error('inventoryForm.existencia')<span class="text-xs text-red-700">{{ $message }}</span>@enderror
                                    </label>
                                    <div class="flex justify-end gap-2 sm:col-span-3">
                                        <button type="button" wire:click="cancelInventoryRecord" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">Cancelar</button>
                                        <button type="submit" class="rounded-lg bg-red-900 px-4 py-2 text-sm font-bold text-white">Guardar existencia</button>
                                    </div>
                                </form>
                            @endif
                            <div class="overflow-x-auto">
                                <table class="w-full text-left text-sm">
                                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                                        <tr><th class="px-5 py-4">EPP</th><th class="px-5 py-4">Talla</th><th class="px-5 py-4">Existencia</th><th class="px-5 py-4">Acciones</th></tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @forelse ($inventoryRecords as $inventory)
                                            <tr wire:key="epp-inventory-{{ $inventory->id }}">
                                                <td class="px-5 py-4 font-semibold text-slate-900">{{ $inventory->equipoSeguridad?->tipo_epp ?? '—' }}</td>
                                                <td class="px-5 py-4">{{ $inventory->talla ?? 'Sin talla' }}</td>
                                                <td class="px-5 py-4">{{ $inventory->existencia }}</td>
                                                <td class="px-5 py-4">
                                                    @can('update', $inventory)
                                                        <button type="button" wire:click="editInventoryRecord({{ $inventory->id }})" class="text-xs font-bold text-red-800 hover:text-red-950">Ajustar existencia</button>
                                                    @endcan
                                                    @can('delete', $inventory)
                                                        <button
                                                            type="button"
                                                            wire:click="deleteInventory({{ $inventory->id }})"
                                                            wire:confirm="¿Eliminar esta variante del inventario? EPP: {{ $inventory->equipoSeguridad?->tipo_epp ?? '—' }}. Talla: {{ $inventory->talla ?? 'Sin talla' }}. Existencia: {{ $inventory->existencia }}. Esta acción no se puede deshacer."
                                                            class="ml-2 text-xs font-bold text-red-700 hover:text-red-950"
                                                        >Eliminar</button>
                                                    @endcan
                                                </td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="4" class="px-5 py-10 text-center text-sm text-slate-500">No hay existencias registradas.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                            <div class="border-t border-slate-100 px-5 py-4">{{ $inventoryRecords->links() }}</div>
                        </section>
                    @endif
                @endif
            </main>
        </section>
    </div>
</div>
