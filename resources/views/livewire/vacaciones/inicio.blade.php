<div class="relative min-h-screen overflow-hidden bg-slate-50">
    <div aria-hidden="true" class="pointer-events-none absolute inset-0 overflow-hidden">
        <div class="absolute -right-56 -top-72 h-[560px] w-[560px] rotate-45 bg-red-950"></div>
        <div class="absolute -right-32 -top-64 h-[520px] w-[520px] rotate-45 border-2 border-red-700/20"></div>
        <div class="absolute -bottom-80 -left-64 h-[560px] w-[560px] rotate-45 bg-red-950/95"></div>
        <div class="absolute left-[42%] top-[18%] h-80 w-80 rotate-45 border border-slate-200/60"></div>
    </div>

    <div class="relative flex min-h-screen">
        <aside class="sticky top-0 flex h-screen w-72 shrink-0 flex-col border-r border-slate-200/80 bg-white/95 shadow-xl shadow-slate-900/5 backdrop-blur-xl">
            <div class="border-b border-slate-100 px-7 py-8">
                <div class="flex items-center gap-4">
                    <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-red-900 text-xl font-black text-white shadow-lg shadow-red-900/20">GC</div>
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.22em] text-red-800">Grupo CAVI</p>
                        <p class="mt-1 text-sm font-semibold text-slate-900">Capital Humano</p>
                    </div>
                </div>
                <div class="mt-8">
                    <p class="text-xs font-semibold uppercase tracking-[0.25em] text-slate-400">Gerencia</p>
                    <h2 class="mt-1 text-xl font-black text-slate-950">CH/Vacaciones</h2>
                    <div class="mt-3 h-1 w-12 rounded-full bg-red-800"></div>
                </div>
            </div>

            <nav class="flex-1 space-y-1.5 overflow-y-auto px-4 py-6">
                @foreach (['inicio' => 'Inicio'] as $key => $label)
                    <button type="button" wire:click="openSection('{{ $key }}')" class="{{ $section === $key ? 'flex w-full items-center gap-3 rounded-xl bg-red-900 px-4 py-3 text-left text-sm font-semibold text-white shadow-md shadow-red-900/15' : 'flex w-full items-center gap-3 rounded-xl px-4 py-3 text-left text-sm font-medium text-slate-600 transition hover:bg-red-50 hover:text-red-900' }}">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg {{ $section === $key ? 'bg-white/10' : 'bg-slate-100' }}">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 11.5 12 4l9 7.5M5 10v10h14V10M9 20v-6h6v6" /></svg>
                        </span>
                        {{ $label }}
                    </button>
                @endforeach

                @if ($canViewVacaciones)
                    <button type="button" wire:click="openSection('vacaciones')" class="{{ $section === 'vacaciones' ? 'flex w-full items-center gap-3 rounded-xl bg-red-900 px-4 py-3 text-left text-sm font-semibold text-white shadow-md shadow-red-900/15' : 'flex w-full items-center gap-3 rounded-xl px-4 py-3 text-left text-sm font-medium text-slate-600 transition hover:bg-red-50 hover:text-red-900' }}">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg {{ $section === 'vacaciones' ? 'bg-white/10' : 'bg-slate-100' }}">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 3v3m8-3v3M4 9h16M5 5h14a1 1 0 0 1 1 1v13H4V6a1 1 0 0 1 1-1Zm3 8h3m-3 4h3" /></svg>
                        </span>
                        Vacaciones
                    </button>
                    <button type="button" wire:click="openSection('historial')" class="{{ $section === 'historial' ? 'flex w-full items-center gap-3 rounded-xl bg-red-900 px-4 py-3 text-left text-sm font-semibold text-white shadow-md shadow-red-900/15' : 'flex w-full items-center gap-3 rounded-xl px-4 py-3 text-left text-sm font-medium text-slate-600 transition hover:bg-red-50 hover:text-red-900' }}">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg {{ $section === 'historial' ? 'bg-white/10' : 'bg-slate-100' }}">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 5h16M4 10h16M4 15h10m-9 5h14a1 1 0 0 0 1-1V5a1 1 0 0 0-1-1H5a1 1 0 0 0-1 1v14a1 1 0 0 0 1 1Z" /></svg>
                        </span>
                        Historial de vacaciones
                    </button>
                @endif

                @if ($canViewExpedientes)
                    <button type="button" wire:click="openSection('expedientes')" class="{{ $section === 'expedientes' ? 'flex w-full items-center gap-3 rounded-xl bg-red-900 px-4 py-3 text-left text-sm font-semibold text-white shadow-md shadow-red-900/15' : 'flex w-full items-center gap-3 rounded-xl px-4 py-3 text-left text-sm font-medium text-slate-600 transition hover:bg-red-50 hover:text-red-900' }}">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg {{ $section === 'expedientes' ? 'bg-white/10' : 'bg-slate-100' }}">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7 3h7l5 5v13H5V3h2Zm6 1v5h5M8 13h8m-8 4h8" /></svg>
                        </span>
                        Expedientes
                    </button>
                @endif

                @if (auth()->user()->can('viewAny', \App\Models\Vacacion::class) && auth()->user()->can('viewAny', \App\Models\Trabajador::class))
                    <button type="button" wire:click="openSection('reportes')" class="{{ $section === 'reportes' ? 'flex w-full items-center gap-3 rounded-xl bg-red-900 px-4 py-3 text-left text-sm font-semibold text-white shadow-md shadow-red-900/15' : 'flex w-full items-center gap-3 rounded-xl px-4 py-3 text-left text-sm font-medium text-slate-600 transition hover:bg-red-50 hover:text-red-900' }}">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg {{ $section === 'reportes' ? 'bg-white/10' : 'bg-slate-100' }}">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5 4h14v16H5zM8 8h8M8 12h8m-8 4h5" /></svg>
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
            <header class="border-b border-slate-200/80 bg-white/80 px-6 py-5 backdrop-blur-xl sm:px-10">
                <p class="text-xs font-bold uppercase tracking-[0.23em] text-red-800">Sistema de Información</p>
                <p class="mt-1 text-sm font-medium text-slate-500">Capital Humano · CH/Vacaciones</p>
            </header>

            <main class="space-y-6 px-6 py-8 sm:px-10">
                @if (session('status'))
                    <div role="status" class="rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-800">{{ session('status') }}</div>
                @endif

                @if ($section === 'inicio')
                    <div>
                        <h1 class="text-3xl font-black text-slate-950">Inicio</h1>
                        <p class="mt-2 text-sm text-slate-600">Consulta de trabajadores y periodos de vacaciones registrados.</p>
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                        @if ($activeWorkersCount !== null)
                            <article class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
                                <p class="text-xs font-bold uppercase tracking-[0.18em] text-slate-400">Trabajadores activos</p>
                                <p class="mt-3 text-3xl font-black text-slate-950">{{ number_format($activeWorkersCount) }}</p>
                            </article>
                        @endif
                        @if ($vacacionesCount !== null)
                            <article class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
                                <p class="text-xs font-bold uppercase tracking-[0.18em] text-slate-400">Vacaciones registradas</p>
                                <p class="mt-3 text-3xl font-black text-slate-950">{{ number_format($vacacionesCount) }}</p>
                            </article>
                        @endif
                        @if ($currentVacacionesCount !== null)
                            <article class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
                                <p class="text-xs font-bold uppercase tracking-[0.18em] text-slate-400">Actualmente de vacaciones</p>
                                <p class="mt-3 text-3xl font-black text-slate-950">{{ number_format($currentVacacionesCount) }}</p>
                            </article>
                        @endif
                    </div>

                    @if ($canViewVacaciones)
                        <div class="grid gap-6 xl:grid-cols-2">
                            <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                                <div class="border-b border-slate-100 px-6 py-5">
                                    <h2 class="text-lg font-black text-slate-950">Vacaciones actuales</h2>
                                    <p class="mt-1 text-sm text-slate-500">Periodos registrados que incluyen la fecha de hoy.</p>
                                </div>
                                <div class="divide-y divide-slate-100">
                                    @forelse ($recentVacaciones as $vacacion)
                                        <div wire:key="current-vacation-{{ $vacacion->id }}" class="flex items-center justify-between gap-4 px-6 py-4">
                                            <div class="min-w-0">
                                                <p class="truncate text-sm font-semibold text-slate-900">{{ $vacacion->trabajador?->nombre }} {{ $vacacion->trabajador?->apellido_paterno }} {{ $vacacion->trabajador?->apellido_materno }}</p>
                                                <p class="mt-1 text-xs text-slate-500">{{ $vacacion->trabajador?->nt ?? '—' }} · {{ $vacacion->fecha_inicio->format('d/m/Y') }} — {{ $vacacion->fecha_fin->format('d/m/Y') }}</p>
                                            </div>
                                            @if ($vacacion->trabajador && auth()->user()->can('view', $vacacion->trabajador))
                                                <a href="{{ route('trabajadores.expediente', $vacacion->trabajador) }}" class="shrink-0 text-xs font-bold text-red-800 hover:text-red-950">Expediente</a>
                                            @endif
                                        </div>
                                    @empty
                                        <p class="px-6 py-8 text-sm text-slate-500">No hay periodos actuales registrados.</p>
                                    @endforelse
                                </div>
                            </section>

                            <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                                <div class="border-b border-slate-100 px-6 py-5">
                                    <h2 class="text-lg font-black text-slate-950">Próximas vacaciones</h2>
                                    <p class="mt-1 text-sm text-slate-500">Los siguientes periodos registrados.</p>
                                </div>
                                <div class="divide-y divide-slate-100">
                                    @forelse ($upcomingVacaciones as $vacacion)
                                        <div wire:key="upcoming-vacation-{{ $vacacion->id }}" class="flex items-center justify-between gap-4 px-6 py-4">
                                            <div class="min-w-0">
                                                <p class="truncate text-sm font-semibold text-slate-900">{{ $vacacion->trabajador?->nombre }} {{ $vacacion->trabajador?->apellido_paterno }} {{ $vacacion->trabajador?->apellido_materno }}</p>
                                                <p class="mt-1 text-xs text-slate-500">{{ $vacacion->trabajador?->nt ?? '—' }} · {{ $vacacion->fecha_inicio->format('d/m/Y') }} — {{ $vacacion->fecha_fin->format('d/m/Y') }}</p>
                                            </div>
                                            @if ($vacacion->trabajador && auth()->user()->can('view', $vacacion->trabajador))
                                                <a href="{{ route('trabajadores.expediente', $vacacion->trabajador) }}" class="shrink-0 text-xs font-bold text-red-800 hover:text-red-950">Expediente</a>
                                            @endif
                                        </div>
                                    @empty
                                        <p class="px-6 py-8 text-sm text-slate-500">No hay próximas vacaciones registradas.</p>
                                    @endforelse
                                </div>
                            </section>
                        </div>
                    @endif
                @endif

                @if ($section === 'vacaciones' && $vacaciones)
                    <div class="flex flex-wrap items-end justify-between gap-4">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-[0.2em] text-red-800">CH/Vacaciones</p>
                            <h1 class="mt-1 text-3xl font-black text-slate-950">Vacaciones</h1>
                            <p class="mt-2 text-sm text-slate-600">Gestión de periodos de vacaciones de trabajadores.</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-4">
                            <label class="flex items-center gap-3 text-sm font-medium text-slate-600">
                                Mostrar
                                <select wire:model.live="vacacionesFilter" class="rounded-lg border-slate-300 text-sm focus:border-red-800 focus:ring-red-800">
                                    <option value="activas">Todas activas</option>
                                    <option value="proximas">Próximas</option>
                                    <option value="en-curso">En curso</option>
                                </select>
                            </label>
                            <label class="flex items-center gap-3 text-sm font-medium text-slate-600">
                                <select wire:model.live="vacacionesPerPage" class="rounded-lg border-slate-300 text-sm focus:border-red-800 focus:ring-red-800">
                                    @foreach ([10, 25, 50, 100] as $size)
                                        <option value="{{ $size }}">{{ $size }}</option>
                                    @endforeach
                                </select>
                            </label>
                            @if ($canCreateVacaciones)
                                <button type="button" wire:click="createVacacion" class="rounded-xl bg-red-900 px-5 py-3 text-sm font-bold text-white shadow-md shadow-red-900/15 hover:bg-red-950">Nueva vacación</button>
                            @endif
                        </div>
                    </div>

                    <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
                        <label for="vacaciones-search" class="mb-2 block text-sm font-semibold text-slate-700">Buscar vacaciones</label>
                        <input id="vacaciones-search" type="search" wire:model.live.debounce.300ms="vacacionesSearch" placeholder="Nombre, apellido, NT, NSS, CURP{{ $canViewHistorial ? ' u obra' : '' }}" class="w-full rounded-xl border-slate-300 text-sm focus:border-red-800 focus:ring-red-800">
                    </div>

                    @if ($mostrarFormularioVacacion)
                        <section class="rounded-2xl border border-red-100 bg-white p-6 shadow-sm">
                            <div class="mb-5 flex items-center justify-between">
                                <div>
                                    <p class="text-xs font-bold uppercase tracking-[0.2em] text-red-800">Vacaciones</p>
                                    <h2 class="mt-1 text-xl font-black text-slate-950">{{ $vacacionId === null ? 'Nueva vacación' : 'Editar vacación' }}</h2>
                                </div>
                                <button type="button" wire:click="cancelVacacionForm" class="text-sm font-semibold text-slate-500 hover:text-slate-900">Cancelar</button>
                            </div>
                            <form wire:submit="saveVacacion" class="space-y-5">
                                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                                    <h3 class="text-sm font-black uppercase tracking-wide text-red-900">Datos del trabajador</h3>
                                    <label class="mt-4 block text-sm font-semibold text-slate-700">
                                        Nombre del trabajador
                                        <div class="mt-2 flex gap-2">
                                            <input type="search" wire:model="trabajadorSearch" wire:keydown.enter.prevent="buscarTrabajador" @disabled($vacacionId !== null) placeholder="Nombre y apellidos" class="min-w-0 flex-1 rounded-xl border-slate-200 px-4 py-3 text-sm focus:border-red-800 focus:ring-red-800">
                                            <button type="button" wire:click="buscarTrabajador" @disabled($vacacionId !== null) aria-label="Buscar trabajador" class="inline-flex items-center justify-center rounded-xl bg-red-900 px-4 text-white shadow-sm transition hover:bg-red-950 disabled:cursor-not-allowed disabled:opacity-50">
                                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8" stroke-width="2" /><path stroke-linecap="round" stroke-width="2" d="m16 16 4.5 4.5" /></svg>
                                            </button>
                                        </div>
                                        @error('trabajadorSearch')<span class="mt-1 block text-xs font-medium text-red-700">{{ $message }}</span>@enderror
                                        @error('form.trabajador_id')<span class="mt-1 block text-xs font-medium text-red-700">{{ $message }}</span>@enderror
                                    </label>

                                    @if ($trabajadorSearchPerformed && count($workerMatches) === 0)
                                        <p role="status" class="mt-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-semibold text-amber-900">No se encontraron trabajadores</p>
                                    @elseif (count($workerMatches) > 1)
                                        <ul class="mt-3 divide-y divide-slate-100 overflow-hidden rounded-xl border border-slate-200">
                                            @foreach ($workerMatches as $match)
                                                <li wire:key="worker-match-{{ $match->trabajador_id }}">
                                                    <button type="button" wire:click="seleccionarTrabajador({{ $match->trabajador_id }})" class="flex w-full flex-wrap items-center justify-between gap-2 px-4 py-3 text-left text-sm hover:bg-red-50">
                                                        <span class="font-semibold text-slate-900">{{ $match->trabajador?->nombre }} {{ $match->trabajador?->apellido_paterno }} {{ $match->trabajador?->apellido_materno }}</span>
                                                        <span class="text-slate-500">NT {{ $match->trabajador?->nt ?? 'No registrado' }} · {{ $match->puesto?->nombre ?? 'No registrado' }}</span>
                                                    </button>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @endif

                                    <div class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                                        @foreach ([
                                            'Número de empleado (NT)' => $selectedWorker?->nt,
                                            'Nombre completo' => $selectedWorker ? trim($selectedWorker->nombre.' '.$selectedWorker->apellido_paterno.' '.$selectedWorker->apellido_materno) : null,
                                            'Categoría o puesto actual' => $selectedHistory?->puesto?->nombre,
                                            'Obra actual' => $selectedHistory?->obra?->nombre,
                                            'Empresa' => null,
                                            'Gerencia organizacional' => $selectedHistory?->gerenciaTrabajador?->nombre ?? $selectedHistory?->gerencia?->nombre,
                                            'Registro patronal' => $selectedHistory?->registro_patronal,
                                            'Lugar de nacimiento' => $selectedWorker?->lugar_nacimiento,
                                            'Fecha de ingreso' => $fechaIngreso ? \Illuminate\Support\Carbon::parse($fechaIngreso)->format('d/m/Y') : null,
                                        ] as $label => $value)
                                            <div class="rounded-xl border border-slate-100 bg-slate-50 px-4 py-3">
                                                <p class="text-xs font-bold uppercase tracking-wide text-slate-500">{{ $label }}</p>
                                                <p class="mt-1 text-sm font-semibold text-slate-900">{{ filled($value) ? $value : 'No registrado' }}</p>
                                            </div>
                                        @endforeach
                                    </div>
                                </section>

                                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                                    <h3 class="text-sm font-black uppercase tracking-wide text-red-900">Datos vacacionales</h3>
                                    <div class="mt-4 grid gap-3 sm:grid-cols-3">
                                        <label class="block text-sm font-semibold text-slate-700">
                                            Fecha considerada para vacaciones
                                            <input type="date" wire:model.live="form.fecha_considerada" required class="mt-2 w-full rounded-xl border-slate-200 px-4 py-3 text-sm focus:border-red-800 focus:ring-red-800">
                                            @error('form.fecha_considerada')<span class="mt-1 block text-xs font-medium text-red-700">{{ $message }}</span>@enderror
                                        </label>
                                        <label class="block text-sm font-semibold text-slate-700">
                                            Años considerados para vacaciones
                                            <input type="number" min="0" max="65535" step="1" wire:model.live="form.anios_considerados" required class="mt-2 w-full rounded-xl border-slate-200 px-4 py-3 text-sm focus:border-red-800 focus:ring-red-800">
                                            @error('form.anios_considerados')<span class="mt-1 block text-xs font-medium text-red-700">{{ $message }}</span>@enderror
                                        </label>
                                        <label class="block text-sm font-semibold text-slate-700">
                                            Número de días de vacaciones
                                            <input type="number" min="1" max="65535" step="1" wire:model.live="form.dias_autorizados" required class="mt-2 w-full rounded-xl border-slate-200 px-4 py-3 text-sm focus:border-red-800 focus:ring-red-800">
                                            @error('form.dias_autorizados')<span class="mt-1 block text-xs font-medium text-red-700">{{ $message }}</span>@enderror
                                        </label>
                                    </div>
                                    <div class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                                        <div class="rounded-xl border border-slate-100 bg-slate-50 px-4 py-3">
                                            <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Total de días introducidos</p>
                                            <p class="mt-1 text-sm font-semibold text-slate-900">{{ $daySummary['authorized'] }}</p>
                                        </div>
                                        <div class="rounded-xl border border-slate-100 bg-slate-50 px-4 py-3">
                                            <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Días utilizados en períodos</p>
                                            <p class="mt-1 text-sm font-semibold text-slate-900">{{ $daySummary['periodDaysUsed'] }}</p>
                                        </div>
                                        <div class="rounded-xl border border-slate-100 bg-slate-50 px-4 py-3">
                                            <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Días registrados individualmente</p>
                                            <p class="mt-1 text-sm font-semibold text-slate-900">{{ $daySummary['accountDaysUsed'] }}</p>
                                        </div>
                                        <div class="rounded-xl border border-slate-100 bg-slate-50 px-4 py-3">
                                            <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Días restantes disponibles</p>
                                            <p class="mt-1 text-sm font-semibold text-slate-900">{{ $daySummary['remaining'] }}</p>
                                        </div>
                                    </div>
                                    <label class="mt-4 block text-sm font-semibold text-slate-700">
                                        Tipo
                                        <input type="text" maxlength="50" wire:model="form.tipo" required class="mt-2 w-full rounded-xl border-slate-200 px-4 py-3 text-sm focus:border-red-800 focus:ring-red-800">
                                        @error('form.tipo')<span class="mt-1 block text-xs font-medium text-red-700">{{ $message }}</span>@enderror
                                    </label>
                                </section>

                                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                                    <h3 class="text-sm font-black uppercase tracking-wide text-red-900">Períodos</h3>
                                    <p class="mt-1 text-xs text-slate-500">Los períodos deben seguir el orden indicado y no superponerse.</p>
                                    <div class="mt-4 grid gap-4 xl:grid-cols-3">
                                        @foreach ([1 => 'Primer período', 2 => 'Segundo período', 3 => 'Tercer período'] as $number => $title)
                                            <fieldset class="rounded-xl border border-slate-200 p-4">
                                                <legend class="px-2 text-sm font-bold text-slate-800">{{ $title }}</legend>
                                                @php
                                                    $periodPrefix = $number === 1 ? 'form.' : 'form.periodos.'.$number.'.';
                                                    $startField = $periodPrefix.'fecha_inicio';
                                                    $endField = $periodPrefix.'fecha_fin';
                                                    $returnField = $periodPrefix.'fecha_regreso';
                                                @endphp
                                                <label class="mt-2 block text-xs font-semibold text-slate-600">
                                                    Del
                                                    <input type="date" wire:model.live="{{ $startField }}" @required($number === 1) class="mt-1 w-full rounded-lg border-slate-200 text-sm focus:border-red-800 focus:ring-red-800">
                                                    @error($startField)<span class="mt-1 block text-xs font-medium text-red-700">{{ $message }}</span>@enderror
                                                </label>
                                                <label class="mt-3 block text-xs font-semibold text-slate-600">
                                                    Al
                                                    <input type="date" wire:model.live="{{ $endField }}" @required($number === 1) class="mt-1 w-full rounded-lg border-slate-200 text-sm focus:border-red-800 focus:ring-red-800">
                                                    @error($endField)<span class="mt-1 block text-xs font-medium text-red-700">{{ $message }}</span>@enderror
                                                </label>
                                                <label class="mt-3 block text-xs font-semibold text-slate-600">
                                                    Regreso
                                                    <input type="date" wire:model.live="{{ $returnField }}" @required($number === 1) class="mt-1 w-full rounded-lg border-slate-200 text-sm focus:border-red-800 focus:ring-red-800">
                                                    @error($returnField)<span class="mt-1 block text-xs font-medium text-red-700">{{ $message }}</span>@enderror
                                                </label>
                                                @if ($number === 1)
                                                    <p class="mt-3 text-xs font-semibold text-slate-500">Días del período: {{ $daySummary['periodDays'][$number] }}</p>
                                                @else
                                                    <p class="mt-3 text-xs font-semibold text-slate-500">Días del período: {{ $daySummary['periodDays'][$number] }}</p>
                                                @endif
                                            </fieldset>
                                        @endforeach
                                    </div>
                                </section>

                                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                                    <div class="flex flex-wrap items-end justify-between gap-3">
                                        <div>
                                            <h3 class="text-sm font-black uppercase tracking-wide text-red-900">Días a cuenta de vacaciones</h3>
                                            <p class="mt-1 text-xs text-slate-500">Cada fecha se registra una sola vez y no debe estar dentro de un período. Campos disponibles: {{ $daySummary['accountDaySlots'] }}.</p>
                                        </div>
                                        <label class="text-xs font-bold uppercase tracking-wide text-slate-500">
                                            Días a cuenta registrados
                                            <input type="number" readonly value="{{ $daySummary['accountDaysUsed'] }}" class="mt-1 block w-28 rounded-lg border-slate-200 bg-slate-50 text-sm text-slate-800">
                                        </label>
                                    </div>
                                    <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                                        @if ($daySummary['accountDaySlots'] > 0)
                                            @foreach (range(1, $daySummary['accountDaySlots']) as $number)
                                                <label class="block text-sm font-semibold text-slate-700">
                                                    Día {{ $number }}
                                                    <input type="date" wire:model.live="form.dias_cuenta.{{ $number }}" class="mt-1 w-full rounded-lg border-slate-200 text-sm focus:border-red-800 focus:ring-red-800">
                                                    @error('form.dias_cuenta.'.$number)<span class="mt-1 block text-xs font-medium text-red-700">{{ $message }}</span>@enderror
                                                </label>
                                            @endforeach
                                        @else
                                            <p class="text-sm text-slate-500 sm:col-span-2 lg:col-span-3">No hay días disponibles para registrar a cuenta.</p>
                                        @endif
                                    </div>
                                    @if ($daySummary['exceedsAllowance'])
                                        <p role="alert" class="mt-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-800">Los días utilizados superan el número autorizado. Reduce períodos o días a cuenta antes de guardar.</p>
                                    @endif
                                </section>

                                <div class="flex flex-wrap items-end justify-end gap-3">
                                    <button type="button" wire:click="cancelVacacionForm" class="rounded-xl border border-slate-200 px-5 py-3 text-sm font-bold text-slate-700 hover:bg-slate-50">Cancelar</button>
                                    <button type="submit" class="rounded-xl bg-red-900 px-5 py-3 text-sm font-bold text-white hover:bg-red-950">{{ $vacacionId === null ? 'Guardar vacaciones' : 'Actualizar vacación' }}</button>
                                </div>
                            </form>
                            @if ($incapacityOverlap)
                                <div role="status" class="mt-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-semibold text-amber-900">
                                    Advertencia: las fechas seleccionadas se superponen con una incapacidad registrada. Puedes guardar las vacaciones; no se modificará ninguno de los registros.
                                </div>
                            @endif
                        </section>
                    @endif

                    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                                    <tr>
                                        <th class="px-5 py-4">Folio</th>
                                        <th class="px-5 py-4">Trabajador</th>
                                        <th class="px-5 py-4">NT</th>
                                        @if ($canViewHistorial)<th class="px-5 py-4">Obra</th>@endif
                                        <th class="px-5 py-4">Tipo</th>
                                        <th class="px-5 py-4">Fecha inicio</th>
                                        <th class="px-5 py-4">Término, regreso y detalles</th>
                                        <th class="px-5 py-4">Días</th>
                                        <th class="px-5 py-4">Estado</th>
                                        <th class="px-5 py-4">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @forelse ($vacaciones as $vacacion)
                                        <tr wire:key="vacation-{{ $vacacion->id }}" class="hover:bg-slate-50/70">
                                            <td class="whitespace-nowrap px-5 py-4 font-semibold text-slate-700">{{ $vacacion->folio }}</td>
                                            <td class="px-5 py-4 font-semibold text-slate-900">{{ $vacacion->trabajador?->nombre }} {{ $vacacion->trabajador?->apellido_paterno }} {{ $vacacion->trabajador?->apellido_materno }}</td>
                                            <td class="px-5 py-4">{{ $vacacion->trabajador?->nt ?? '—' }}</td>
                                            @if ($canViewHistorial)
                                                <td class="px-5 py-4">
                                                    {{ $vacacion->trabajador?->currentHistorial?->obra?->nombre ?? '—' }}
                                                </td>
                                            @endif
                                            <td class="px-5 py-4">{{ $vacacion->tipo }}</td>
                                            <td class="px-5 py-4">{{ $vacacion->fecha_inicio->format('d/m/Y') }}</td>
                                            <td class="px-5 py-4">
                                                <p>{{ $vacacion->fecha_fin->format('d/m/Y') }}</p>
                                                @if ($vacacion->fecha_regreso)
                                                    <p class="mt-1 text-xs text-slate-500">Regreso: {{ $vacacion->fecha_regreso->format('d/m/Y') }}</p>
                                                @endif
                                                @foreach ($vacacion->periodos as $periodo)
                                                    <p class="mt-2 text-xs text-slate-600">Período {{ $periodo->numero }}: {{ $periodo->fecha_inicio->format('d/m/Y') }}–{{ $periodo->fecha_fin->format('d/m/Y') }} · Regreso {{ $periodo->fecha_regreso->format('d/m/Y') }}</p>
                                                @endforeach
                                                @if ($vacacion->diasCuenta->isNotEmpty())
                                                    <p class="mt-2 text-xs text-slate-600">Días a cuenta: {{ $vacacion->diasCuenta->map(fn ($dia) => $dia->fecha->format('d/m/Y'))->join(', ') }}</p>
                                                @endif
                                            </td>
                                            <td class="px-5 py-4">{{ $vacacion->dias }}</td>
                                            <td class="px-5 py-4">
                                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-bold {{ $vacacion->estaEnCurso() ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-800' }}">{{ $vacacion->estado_vigencia }}</span>
                                            </td>
                                            <td class="px-5 py-4">
                                                <div class="flex flex-wrap items-center gap-3">
                                                    @if ($vacacion->trabajador && auth()->user()->can('view', $vacacion->trabajador))
                                                        <a href="{{ route('trabajadores.expediente', $vacacion->trabajador) }}" class="text-xs font-bold text-red-800 hover:text-red-950">Abrir expediente</a>
                                                    @endif
                                                    @can('update', $vacacion)
                                                        <button type="button" wire:click="editVacacion({{ $vacacion->id }})" class="text-xs font-bold text-slate-600 hover:text-slate-950">Editar</button>
                                                    @endcan
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="{{ $canViewHistorial ? 10 : 9 }}" class="px-5 py-12 text-center text-sm text-slate-500">No hay vacaciones próximas o en curso.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <div class="border-t border-slate-100 px-5 py-4">{{ $vacaciones->links() }}</div>
                    </section>
                @endif

                @if ($section === 'historial' && $historialVacaciones)
                    <div class="flex flex-wrap items-end justify-between gap-4">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-[0.2em] text-red-800">CH/Vacaciones</p>
                            <h1 class="mt-1 text-3xl font-black text-slate-950">Historial de vacaciones</h1>
                            <p class="mt-2 text-sm text-slate-600">Periodos finalizados; estos registros son de solo lectura.</p>
                        </div>
                        <label class="flex items-center gap-3 text-sm font-medium text-slate-600">
                            Mostrar
                            <select wire:model.live="vacacionesPerPage" class="rounded-lg border-slate-300 text-sm focus:border-red-800 focus:ring-red-800">
                                @foreach ([10, 25, 50, 100] as $size)
                                    <option value="{{ $size }}">{{ $size }}</option>
                                @endforeach
                            </select>
                        </label>
                    </div>

                    <div class="grid gap-4 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:grid-cols-3">
                        <label class="text-sm font-semibold text-slate-700">
                            Buscar historial
                            <input type="search" wire:model.live.debounce.300ms="historialVacacionesSearch" placeholder="Folio, nombre, apellido o NT" class="mt-2 w-full rounded-xl border-slate-300 text-sm focus:border-red-800 focus:ring-red-800">
                        </label>
                        <label class="text-sm font-semibold text-slate-700">
                            Año de término
                            <input type="number" min="1900" max="{{ today()->year }}" wire:model.live.debounce.300ms="historialVacacionesYear" placeholder="Todos" class="mt-2 w-full rounded-xl border-slate-300 text-sm focus:border-red-800 focus:ring-red-800">
                        </label>
                        <label class="text-sm font-semibold text-slate-700">
                            Mes de término
                            <select wire:model.live="historialVacacionesMonth" class="mt-2 w-full rounded-xl border-slate-300 text-sm focus:border-red-800 focus:ring-red-800">
                                <option value="">Todos</option>
                                @foreach ([1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril', 5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto', 9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'] as $month => $label)
                                    <option value="{{ $month }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                    </div>

                    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                                    <tr>
                                        <th class="px-5 py-4">Folio</th>
                                        <th class="px-5 py-4">Trabajador</th>
                                        <th class="px-5 py-4">NT</th>
                                        <th class="px-5 py-4">Tipo</th>
                                        <th class="px-5 py-4">Inicio</th>
                                        <th class="px-5 py-4">Fin</th>
                                        <th class="px-5 py-4">Días</th>
                                        <th class="px-5 py-4">Estado</th>
                                        <th class="px-5 py-4">Expediente</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @forelse ($historialVacaciones as $vacacion)
                                        <tr wire:key="historical-vacation-{{ $vacacion->id }}" class="hover:bg-slate-50/70">
                                            <td class="whitespace-nowrap px-5 py-4 font-semibold text-slate-700">{{ $vacacion->folio }}</td>
                                            <td class="px-5 py-4 font-semibold text-slate-900">{{ $vacacion->trabajador?->nombre }} {{ $vacacion->trabajador?->apellido_paterno }} {{ $vacacion->trabajador?->apellido_materno }}</td>
                                            <td class="px-5 py-4">{{ $vacacion->trabajador?->nt ?? '—' }}</td>
                                            <td class="px-5 py-4">{{ $vacacion->tipo }}</td>
                                            <td class="whitespace-nowrap px-5 py-4">{{ $vacacion->fecha_inicio->format('d/m/Y') }}</td>
                                            <td class="whitespace-nowrap px-5 py-4">{{ $vacacion->fecha_fin->format('d/m/Y') }}</td>
                                            <td class="px-5 py-4">{{ $vacacion->dias }}</td>
                                            <td class="px-5 py-4"><span class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-600">Finalizada</span></td>
                                            <td class="px-5 py-4">
                                                @if ($vacacion->trabajador && auth()->user()->can('view', $vacacion->trabajador))
                                                    <a href="{{ route('trabajadores.expediente', $vacacion->trabajador) }}" class="text-xs font-bold text-red-800 hover:text-red-950">Ver expediente</a>
                                                @else
                                                    <span class="text-xs text-slate-400">Sin permiso</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="9" class="px-5 py-12 text-center text-sm text-slate-500">No hay vacaciones finalizadas con estos filtros.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <div class="border-t border-slate-100 px-5 py-4">{{ $historialVacaciones->links() }}</div>
                    </section>
                @endif

                @if ($section === 'expedientes' && $workers)
                    <div class="flex flex-wrap items-end justify-between gap-4">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-[0.2em] text-red-800">Trabajadores</p>
                            <h1 class="mt-1 text-3xl font-black text-slate-950">Expedientes</h1>
                        </div>
                        <label class="flex items-center gap-3 text-sm font-medium text-slate-600">
                            Mostrar
                            <select wire:model.live="workersPerPage" class="rounded-lg border-slate-300 text-sm focus:border-red-800 focus:ring-red-800">
                                @foreach ([10, 25, 50, 100] as $size)
                                    <option value="{{ $size }}">{{ $size }}</option>
                                @endforeach
                            </select>
                        </label>
                    </div>

                    <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
                        <label for="workers-search" class="mb-2 block text-sm font-semibold text-slate-700">Buscar trabajador</label>
                        <input id="workers-search" type="search" wire:model.live.debounce.300ms="workersSearch" placeholder="Nombre, apellido, NT, NSS, CURP, obra, departamento o puesto" class="w-full rounded-xl border-slate-300 text-sm focus:border-red-800 focus:ring-red-800">
                    </div>

                    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                                    <tr>
                                        <th class="px-5 py-4">#</th>
                                        <th class="px-5 py-4">Nombre</th>
                                        <th class="px-5 py-4">NT</th>
                                        <th class="px-5 py-4">Obra actual</th>
                                        <th class="px-5 py-4">Departamento</th>
                                        <th class="px-5 py-4">Puesto</th>
                                        @if (auth()->user()->can('viewAny', App\Models\Vacacion::class))<th class="px-5 py-4">Vacaciones</th>@endif
                                        <th class="px-5 py-4">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @forelse ($workers as $history)
                                        <tr wire:key="worker-history-{{ $history->id }}" class="hover:bg-slate-50/70">
                                            <td class="px-5 py-4 text-slate-500">{{ $workers->firstItem() + $loop->index }}</td>
                                            <td class="px-5 py-4 font-semibold text-slate-900">{{ $history->trabajador?->nombre }} {{ $history->trabajador?->apellido_paterno }} {{ $history->trabajador?->apellido_materno }}</td>
                                            <td class="px-5 py-4">{{ $history->trabajador?->nt ?? '—' }}</td>
                                            <td class="px-5 py-4">{{ $history->obra?->nombre ?? '—' }}</td>
                                            <td class="px-5 py-4">{{ $history->departamento?->nombre ?? '—' }}</td>
                                            <td class="px-5 py-4">{{ $history->puesto?->nombre ?? '—' }}</td>
                                            @if (auth()->user()->can('viewAny', App\Models\Vacacion::class))<td class="px-5 py-4">{{ $history->trabajador?->vacaciones_count ?? 0 }}</td>@endif
                                            <td class="px-5 py-4">
                                                @if ($history->trabajador && auth()->user()->can('view', $history->trabajador))
                                                    <a href="{{ route('trabajadores.expediente', $history->trabajador) }}" class="inline-flex rounded-lg bg-red-900 px-3 py-2 text-xs font-bold text-white hover:bg-red-950">Abrir expediente</a>
                                                @else
                                                    <span class="text-xs text-slate-400">Sin permiso</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="{{ auth()->user()->can('viewAny', App\Models\Vacacion::class) ? 8 : 7 }}" class="px-5 py-12 text-center text-sm text-slate-500">No se encontraron expedientes.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <div class="border-t border-slate-100 px-5 py-4">{{ $workers->links() }}</div>
                    </section>
                @endif

                @if ($section === 'reportes')
                    <livewire:reportes.generador />
                @endif
            </main>
        </section>
    </div>
</div>
