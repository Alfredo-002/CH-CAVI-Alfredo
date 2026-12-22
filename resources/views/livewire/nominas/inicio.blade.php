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
                    <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-red-900 text-xl font-black text-white shadow-lg shadow-red-900/20">GC</div>
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.22em] text-red-800">Grupo CAVI</p>
                        <p class="mt-1 text-sm font-semibold text-slate-900">Capital Humano</p>
                    </div>
                </div>
                <div class="mt-8">
                    <p class="text-xs font-semibold uppercase tracking-[0.25em] text-slate-400">Gerencia</p>
                    <h2 class="mt-1 text-2xl font-black text-slate-950">Nóminas</h2>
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
                        'expedientes' => 'Expedientes',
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

                @can('viewAny', App\Models\Contrato::class)
                    <button type="button" wire:click="openSection('contratos')"
                        class="{{ $section === 'contratos' ? 'flex w-full items-center gap-3 rounded-xl bg-red-900 px-4 py-3 text-left text-sm font-semibold text-white shadow-md' : 'flex w-full items-center gap-3 rounded-xl px-4 py-3 text-left text-sm font-medium text-slate-600 transition hover:bg-red-50 hover:text-red-900' }}">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg {{ $section === 'contratos' ? 'bg-white/10' : 'bg-slate-100' }}">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7 3h7l5 5v13H5V3h2Zm7 1v5h5M8 13h8m-8 4h5"/></svg>
                        </span>
                        Contratos
                    </button>
                @endcan

                @can('viewAny', App\Models\MovimientoAfiliatorio::class)
                    <button type="button" wire:click="openSection('movimientos-afiliatorios')"
                        class="{{ $section === 'movimientos-afiliatorios' ? 'flex w-full items-center gap-3 rounded-xl bg-red-900 px-4 py-3 text-left text-sm font-semibold text-white shadow-md' : 'flex w-full items-center gap-3 rounded-xl px-4 py-3 text-left text-sm font-medium text-slate-600 transition hover:bg-red-50 hover:text-red-900' }}">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg {{ $section === 'movimientos-afiliatorios' ? 'bg-white/10' : 'bg-slate-100' }}">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2m7-10a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm13 4h-6m3-3v6"/></svg>
                        </span>
                        Movimientos afiliatorios
                    </button>
                @endcan

                @can('viewAny', App\Models\CambioSalarial::class)
                    <button
                        type="button"
                        wire:click="openSection('salarios')"
                        class="{{ $section === 'salarios'
                            ? 'flex w-full items-center gap-3 rounded-xl bg-red-900 px-4 py-3 text-left text-sm font-semibold text-white shadow-md shadow-red-900/15'
                            : 'flex w-full items-center gap-3 rounded-xl px-4 py-3 text-left text-sm font-medium text-slate-600 transition hover:bg-red-50 hover:text-red-900' }}"
                    >
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg {{ $section === 'salarios' ? 'bg-white/10' : 'bg-slate-100' }}">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 2v20m5-15H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6" />
                            </svg>
                        </span>
                        Gestión Salarial
                    </button>
                @endcan

                @can('viewAny', App\Models\Incapacidad::class)
                    @can('viewAny', App\Models\Trabajador::class)
                        @foreach ([
                            'incapacidades' => 'Incapacidades',
                            'historial-incapacidades' => 'Historial de incapacidades',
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
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 3v18m9-9H3m3.5-6.5 11 11m0-11-11 11" />
                                    </svg>
                                </span>
                                {{ $label }}
                            </button>
                        @endforeach
                    @endcan
                @endcan

                @if (auth()->user()->can('viewAny', \App\Models\Trabajador::class) && (auth()->user()->can('viewAny', \App\Models\HistorialTrabajador::class) || auth()->user()->can('viewAny', \App\Models\Incapacidad::class)))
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
                <p class="mt-1 text-sm font-medium text-slate-500">Administración de capital humano</p>
            </header>

            <main class="space-y-6 px-10 py-8">
                @if (session('status'))
                    <div role="status" class="rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-800">{{ session('status') }}</div>
                @endif

                @if ($section === 'reportes')
                    <livewire:reportes.generador />
                @endif

                @if ($section === 'inicio')
                    <div>
                        <h1 class="text-3xl font-black text-slate-950">Inicio</h1>
                        <p class="mt-2 text-sm text-slate-600">Actividad laboral e incapacidades registradas.</p>
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-5">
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
                        @if ($currentIncapacityCount !== null)
                            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
                                <p class="text-xs font-bold uppercase tracking-[0.18em] text-slate-400">Incapacidades vigentes</p>
                                <p class="mt-3 text-3xl font-black text-slate-950">{{ number_format($currentIncapacityCount) }}</p>
                                @if ($canViewWorkers)
                                    <button type="button" wire:click="openSection('incapacidades')" class="mt-3 text-xs font-bold text-red-800 hover:text-red-950">Consultar incapacidades</button>
                                @endif
                            </div>
                            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
                                <p class="text-xs font-bold uppercase tracking-[0.18em] text-slate-400">Incapacidades finalizadas</p>
                                <p class="mt-3 text-3xl font-black text-slate-950">{{ number_format($finalizedIncapacityCount) }}</p>
                                @if ($canViewWorkers)
                                    <button type="button" wire:click="openSection('historial-incapacidades')" class="mt-3 text-xs font-bold text-red-800 hover:text-red-950">Historial de incapacidades</button>
                                @endif
                            </div>
                        @endif
                        @if ($incapacityStatistics !== null)
                            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm xl:col-span-2">
                                <p class="text-xs font-bold uppercase tracking-[0.18em] text-slate-400">Incapacidades de los últimos 12 meses</p>
                                <dl class="mt-4 grid grid-cols-3 gap-3">
                                    <div>
                                        <dt class="text-xs font-semibold text-slate-500">Incapacidades</dt>
                                        <dd class="mt-1 text-2xl font-black text-slate-950">{{ number_format($incapacityStatistics['incapacidades']) }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-xs font-semibold text-slate-500">Días acumulados</dt>
                                        <dd class="mt-1 text-2xl font-black text-slate-950">{{ number_format($incapacityStatistics['dias']) }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-xs font-semibold text-slate-500">Trabajadores afectados</dt>
                                        <dd class="mt-1 text-2xl font-black text-slate-950">{{ number_format($incapacityStatistics['trabajadores']) }}</dd>
                                    </div>
                                </dl>
                            </div>
                        @endif
                    </div>

                    @if ($canViewWorkers)
                        <div class="grid grid-cols-2 gap-6">
                            <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                                <div class="flex items-center justify-between border-b border-slate-100 px-6 py-5">
                                    <div>
                                        <h2 class="text-lg font-black text-slate-950">Altas recientes</h2>
                                        <p class="mt-1 text-sm text-slate-500">Últimos inicios laborales vigentes.</p>
                                    </div>
                                    <button type="button" wire:click="openSection('expedientes')" class="text-sm font-bold text-red-800 hover:text-red-950">Expedientes</button>
                                </div>
                                <div class="divide-y divide-slate-100">
                                    @forelse ($recentHires as $history)
                                        <div class="flex items-center justify-between gap-4 px-6 py-4">
                                            <div class="min-w-0">
                                                <p class="truncate text-sm font-semibold text-slate-900">{{ $history->trabajador?->nombre }} {{ $history->trabajador?->apellido_paterno }} {{ $history->trabajador?->apellido_materno }}</p>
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
                                        <p class="px-6 py-8 text-sm text-slate-500">No hay altas recientes.</p>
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
                                                <p class="truncate text-sm font-semibold text-slate-900">{{ $history->trabajador?->nombre }} {{ $history->trabajador?->apellido_paterno }} {{ $history->trabajador?->apellido_materno }}</p>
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
                                        <p class="px-6 py-8 text-sm text-slate-500">No hay bajas recientes.</p>
                                    @endforelse
                                </div>
                            </section>
                        </div>
                    @endif
                @endif

                @if ($section === 'contratos' && $contracts)
                    <div class="flex items-end justify-between gap-4">
                        <div><p class="text-xs font-bold uppercase tracking-[0.2em] text-red-800">Nóminas</p><h1 class="mt-1 text-3xl font-black text-slate-950">Contratos</h1></div>
                        @can('create', App\Models\Contrato::class)
                            <button type="button" wire:click="openContractForm" class="rounded-xl bg-red-900 px-5 py-3 text-sm font-bold text-white">Registrar contrato</button>
                        @endcan
                    </div>
                    <div class="mt-6">
                        <input type="search" wire:model.live="contractSearch" placeholder="Buscar por nombre, apellidos o NT" class="w-full rounded-xl border-slate-200">
                    </div>
                    @if ($showContractForm)
                        <section class="mt-6 rounded-2xl border border-slate-200 bg-slate-50 p-5">
                            <h2 class="text-lg font-black text-slate-950">{{ $editingContractId ? 'Actualizar contrato' : 'Nuevo contrato' }}</h2>
                            <div class="mt-4 grid gap-4">
                                <div class="md:col-span-2">
                                    <label class="text-xs font-bold uppercase text-slate-500">Trabajador *</label>
                                    <div class="relative mt-1">
                                        <input type="search" wire:model.live="contractWorkerSearch" placeholder="Buscar por nombre, apellidos o NT..." class="w-full rounded-xl border-slate-200 pr-10">
                                        <span class="pointer-events-none absolute right-3 top-3 text-slate-400">🔍</span>
                                    </div>
                                    @if ($contractWorkerSearch !== '')
                                        <div class="mt-2 max-h-48 overflow-y-auto rounded-xl border border-slate-200 bg-white">
                                            @forelse ($contractWorkers as $worker)
                                                <button type="button" wire:click="$set('contractForm.trabajador_id', {{ $worker->id }}); $set('contractWorkerSearch', '{{ addslashes(trim($worker->nt.' '.$worker->nombre.' '.$worker->apellido_paterno.' '.$worker->apellido_materno)) }}')" class="block w-full border-b px-4 py-3 text-left text-sm hover:bg-red-50">
                                                    {{ $worker->nt }} · {{ $worker->nombre }} {{ $worker->apellido_paterno }} {{ $worker->apellido_materno }}
                                                </button>
                                            @empty
                                                <p class="px-4 py-3 text-sm text-slate-500">Sin coincidencias.</p>
                                            @endforelse
                                        </div>
                                    @endif
                                    @error('contractForm.trabajador_id') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="text-xs font-bold uppercase text-slate-500">Tipo de contrato *</label>
                                    <select wire:model="contractForm.tipo" required class="mt-1 w-full rounded-xl border-slate-200">
                                        <option value="">Seleccione...</option>
                                        @foreach (\App\Models\Contrato::TIPOS as $tipo)
                                            <option value="{{ $tipo }}">{{ $tipo }}</option>
                                        @endforeach
                                    </select>
                                    @error('contractForm.tipo') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="text-xs font-bold uppercase text-slate-500">Fecha de registro *</label>
                                    <input type="date" wire:model="contractForm.fecha_registro" required class="mt-1 w-full rounded-xl border-slate-200">
                                    @error('contractForm.fecha_registro') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="text-xs font-bold uppercase text-slate-500">Adjuntar contrato</label>
                                    <input type="file" wire:model="contractForm.documento" accept=".pdf,.jpg,.jpeg,.png" class="mt-1 w-full rounded-xl border-slate-200">
                                    <p class="mt-1 text-xs text-slate-500">PDF, JPG o PNG; máximo 20 MB.</p>
                                    @error('contractForm.documento') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                                    <span wire:loading wire:target="contractForm.documento" class="mt-1 block text-sm text-slate-500">Subiendo contrato…</span>
                                </div>
                            </div>
                            <div class="mt-5 flex gap-3"><button type="button" wire:click="saveContract" class="rounded-xl bg-red-900 px-5 py-3 text-sm font-bold text-white">Guardar</button><button type="button" wire:click="cancelContractForm" class="rounded-xl border border-slate-300 px-5 py-3 text-sm font-bold text-slate-700">Cancelar</button></div>
                        </section>
                    @endif
                    <div class="mt-6 overflow-x-auto rounded-2xl border border-slate-200">
                        <table class="w-full text-left text-sm"><thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-4 py-3">NT</th><th class="px-4 py-3">Trabajador</th><th class="px-4 py-3">Tipo</th><th class="px-4 py-3">Fecha registro</th><th class="px-4 py-3">Acciones</th></tr></thead><tbody class="divide-y">
                            @forelse ($contracts as $contract)
                                <tr wire:key="contract-{{ $contract->id }}">
                                    <td class="px-4 py-3">{{ $contract->trabajador?->nt }}</td>
                                    <td class="px-4 py-3 font-semibold">{{ $contract->trabajador?->nombre }} {{ $contract->trabajador?->apellido_paterno }} {{ $contract->trabajador?->apellido_materno }}</td>
                                    <td class="px-4 py-3">{{ $contract->tipo }}</td>
                                    <td class="px-4 py-3">{{ $contract->fecha_registro?->format('d/m/Y') ?? '—' }}</td>
                                    <td class="px-4 py-3">
                                        <div class="flex flex-wrap gap-3">
                                            @can('view', $contract)
                                                <button type="button" wire:click="showContractDetail({{ $contract->id }})" class="text-xs font-bold text-slate-700">Ver detalle</button>
                                                @if (filled($contract->documento_path))
                                                    <a href="{{ route('contratos.documento', $contract) }}" target="_blank" rel="noopener" class="text-xs font-bold text-red-800">Ver contrato</a>
                                                @endif
                                            @endcan
                                            @can('update', $contract)
                                                <button type="button" wire:click="editContract({{ $contract->id }})" class="text-xs font-bold text-red-800">Editar</button>
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">No hay contratos registrados.</td></tr>
                            @endforelse
                        </tbody></table>
                    </div>
                    @if ($selectedContract)
                        <section role="dialog" aria-modal="true" aria-labelledby="contract-detail-title" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4">
                            <div class="w-full max-w-xl rounded-2xl bg-white p-6 shadow-xl">
                                <div class="flex items-start justify-between gap-4">
                                    <h2 id="contract-detail-title" class="text-lg font-black text-slate-950">Detalle del contrato</h2>
                                    <button type="button" wire:click="closeContractDetail" class="text-sm font-bold text-slate-600">Cerrar</button>
                                </div>
                                <dl class="mt-5 grid gap-4 sm:grid-cols-2">
                                    <div><dt class="text-xs font-bold uppercase text-slate-500">Trabajador</dt><dd class="mt-1 text-sm font-semibold">{{ $selectedContract->trabajador?->nombre }} {{ $selectedContract->trabajador?->apellido_paterno }} {{ $selectedContract->trabajador?->apellido_materno }}</dd></div>
                                    <div><dt class="text-xs font-bold uppercase text-slate-500">NT</dt><dd class="mt-1 text-sm font-semibold">{{ $selectedContract->trabajador?->nt ?? '—' }}</dd></div>
                                    <div><dt class="text-xs font-bold uppercase text-slate-500">Tipo de contrato</dt><dd class="mt-1 text-sm font-semibold">{{ $selectedContract->tipo }}</dd></div>
                                    <div><dt class="text-xs font-bold uppercase text-slate-500">Fecha de registro</dt><dd class="mt-1 text-sm font-semibold">{{ $selectedContract->fecha_registro?->format('d/m/Y') ?? '—' }}</dd></div>
                                </dl>
                                @if (filled($selectedContract->documento_path))
                                    <a href="{{ route('contratos.documento', $selectedContract) }}" target="_blank" rel="noopener" class="mt-5 inline-flex rounded-lg bg-red-900 px-4 py-2 text-sm font-bold text-white">Ver contrato</a>
                                @endif
                            </div>
                        </section>
                    @endif
                    <div class="mt-4">{{ $contracts->links() }}</div>
                @endif

                @if ($section === 'movimientos-afiliatorios' && $affiliationMovements)
                    <div class="flex items-end justify-between gap-4">
                        <div><p class="text-xs font-bold uppercase tracking-[0.2em] text-red-800">Nóminas</p><h1 class="mt-1 text-3xl font-black text-slate-950">Movimientos afiliatorios</h1></div>
                        @can('create', App\Models\MovimientoAfiliatorio::class)
                            <button type="button" wire:click="openAffiliationMovementForm" class="rounded-xl bg-red-900 px-5 py-3 text-sm font-bold text-white">Registrar movimiento</button>
                        @endcan
                    </div>
                    <div class="mt-6"><input type="search" wire:model.live="movementSearch" placeholder="Buscar por nombre, apellidos o NT" class="w-full rounded-xl border-slate-200"></div>
                    @if ($showAffiliationMovementForm)
                        <section class="mt-6 rounded-2xl border border-slate-200 bg-slate-50 p-5">
                            <h2 class="text-lg font-black text-slate-950">Nuevo movimiento afiliatorio</h2>
                            <div class="mt-4 grid gap-4 md:grid-cols-2">
                                <div class="md:col-span-2"><label class="text-xs font-bold uppercase text-slate-500">Trabajador</label><div class="relative mt-1"><input type="search" wire:model.live="movementWorkerSearch" placeholder="Buscar por nombre, apellidos o NT..." class="w-full rounded-xl border-slate-200 pr-10"><span class="pointer-events-none absolute right-3 top-3 text-slate-400">🔍</span></div>
                                    @if ($movementWorkerSearch !== '')
                                        <div class="mt-2 max-h-48 overflow-y-auto rounded-xl border border-slate-200 bg-white">
                                            @foreach ($movementWorkers as $worker)
                                                <button type="button" wire:click="$set('affiliationMovementForm.trabajador_id', {{ $worker->id }}); $set('movementWorkerSearch', '{{ addslashes(trim($worker->nt.' '.$worker->nombre.' '.$worker->apellido_paterno.' '.$worker->apellido_materno)) }}')" class="block w-full border-b px-4 py-3 text-left text-sm hover:bg-red-50">{{ $worker->nt }} · {{ $worker->nombre }} {{ $worker->apellido_paterno }} {{ $worker->apellido_materno }}</button>
                                            @endforeach
                                        </div>
                                    @endif
                                    @error('affiliationMovementForm.trabajador_id') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                                </div>
                                <div><label class="text-xs font-bold uppercase text-slate-500">Empresa *</label><select wire:model="affiliationMovementForm.empresa_id" required class="mt-1 w-full rounded-xl border-slate-200"><option value="">Seleccione...</option>@foreach ($empresas as $empresa)<option value="{{ $empresa->id }}">{{ $empresa->razon_social }} · {{ $empresa->rfc }}</option>@endforeach</select>@error('affiliationMovementForm.empresa_id') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror</div>
                                <div><label class="text-xs font-bold uppercase text-slate-500">Tipo de movimiento *</label><select wire:model="affiliationMovementForm.tipo" required class="mt-1 w-full rounded-xl border-slate-200"><option value="">Seleccione...</option>@foreach (\App\Models\MovimientoAfiliatorio::TIPOS as $tipo)<option value="{{ $tipo }}">{{ $tipo }}</option>@endforeach</select>@error('affiliationMovementForm.tipo') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror</div>
                                <div><label class="text-xs font-bold uppercase text-slate-500">Fecha del movimiento *</label><input type="date" wire:model="affiliationMovementForm.fecha_movimiento" required class="mt-1 w-full rounded-xl border-slate-200">@error('affiliationMovementForm.fecha_movimiento') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror</div>
                                <div><label class="text-xs font-bold uppercase text-slate-500">Registro patronal</label><input type="text" wire:model="affiliationMovementForm.registro_patronal" class="mt-1 w-full rounded-xl border-slate-200">@error('affiliationMovementForm.registro_patronal') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror</div>
                            </div>
                            <div class="mt-5 flex gap-3"><button type="button" wire:click="saveAffiliationMovement" class="rounded-xl bg-red-900 px-5 py-3 text-sm font-bold text-white">Guardar</button><button type="button" wire:click="cancelAffiliationMovementForm" class="rounded-xl border border-slate-300 px-5 py-3 text-sm font-bold text-slate-700">Cancelar</button></div>
                        </section>
                    @endif
                    <div class="mt-6 space-y-4">
                        @forelse ($affiliationMovements as $movement)
                            @include('components.affiliation-movement-card', [
                                'movement' => $movement,
                                'worker' => $movement->trabajador,
                                'wireKey' => 'payroll-movement-'.$movement->id,
                            ])
                        @empty
                            <p class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-5 py-10 text-center text-sm font-semibold text-slate-500">
                                No hay movimientos afiliatorios registrados.
                            </p>
                        @endforelse
                    </div>
                    <div class="mt-4">{{ $affiliationMovements->links() }}</div>
                @endif

                @if ($section === 'expedientes' && $workers)
                    <div class="flex items-end justify-between">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-[0.2em] text-red-800">Trabajadores</p>
                            <h1 class="mt-1 text-3xl font-black text-slate-950">Expedientes</h1>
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
                            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Buscar nombre, NT, NSS, CURP, obra o puesto" class="w-full max-w-xl rounded-xl border-slate-200 bg-slate-50 px-4 py-3 text-sm focus:border-red-800 focus:ring-red-800">
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                                    <tr>
                                        <th class="px-5 py-4">#</th><th class="px-5 py-4">Nombre</th><th class="px-5 py-4">NT</th><th class="px-5 py-4">NSS</th><th class="px-5 py-4">Obra actual</th><th class="px-5 py-4">Puesto actual</th>
                                        @if ($canViewHistory)<th class="px-5 py-4">Salario diario</th>@endif
                                        <th class="px-5 py-4">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @forelse ($workers as $history)
                                        <tr wire:key="payroll-worker-{{ $history->id }}" class="hover:bg-slate-50/70">
                                            <td class="px-5 py-4 text-slate-500">{{ $workers->firstItem() + $loop->index }}</td>
                                            <td class="px-5 py-4 font-semibold text-slate-900">{{ $history->trabajador?->nombre }} {{ $history->trabajador?->apellido_paterno }} {{ $history->trabajador?->apellido_materno }}</td>
                                            <td class="px-5 py-4">{{ $history->trabajador?->nt }}</td>
                                            <td class="px-5 py-4">{{ $history->trabajador?->nss ?? '—' }}</td>
                                            <td class="px-5 py-4">{{ $history->obra?->nombre ?? '—' }}</td>
                                            <td class="px-5 py-4">{{ $history->puesto?->nombre ?? '—' }}</td>
                                            @if ($canViewHistory)<td class="px-5 py-4">{{ $history->salario_diario }}</td>@endif
                                            <td class="px-5 py-4">
                                                @if ($history->trabajador && auth()->user()->can('view', $history->trabajador))
                                                    <a href="{{ route('trabajadores.expediente', $history->trabajador) }}" class="inline-flex rounded-lg bg-red-900 px-3 py-2 text-xs font-bold text-white hover:bg-red-950">Abrir expediente</a>
                                                @else
                                                    <span class="text-xs text-slate-400">Sin acceso</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="{{ $canViewHistory ? 8 : 7 }}" class="px-5 py-12 text-center text-sm text-slate-500">No hay trabajadores activos para mostrar.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <div class="border-t border-slate-100 px-5 py-4">{{ $workers->links() }}</div>
                    </section>
                @endif

                @if ($section === 'salarios' && $salaryWorkers)
                    @if ($selectedSalaryHistory)
                        @php
                            $salaryWorker = $selectedSalaryHistory->trabajador;
                        @endphp
                        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                            <div>
                                <p class="text-xs font-bold uppercase tracking-[0.2em] text-red-800">Gestión Salarial</p>
                                <h1 class="mt-1 text-3xl font-black text-slate-950">Detalle salarial</h1>
                                <p class="mt-2 text-sm text-slate-600">
                                    {{ trim(implode(' ', array_filter([$salaryWorker?->nombre, $salaryWorker?->apellido_paterno, $salaryWorker?->apellido_materno]))) }}
                                    · NT {{ $salaryWorker?->nt ?? '—' }}
                                </p>
                            </div>
                            <div class="flex flex-wrap gap-3">
                                <button type="button" wire:click="closeSalaryDetail" class="rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50">Volver al directorio</button>
                                @if ($canModifySalary && $selectedSalaryHistory->estaVigente())
                                    <button type="button" wire:click="openSalaryForm" class="rounded-xl bg-red-900 px-5 py-3 text-sm font-bold text-white shadow-md transition hover:bg-red-950">Modificar salario</button>
                                @endif
                            </div>
                        </div>

                        <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6">
                            <h2 class="text-lg font-black text-slate-950">Información laboral y salarial vigente</h2>
                            <dl class="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                                <div><dt class="text-xs font-bold uppercase tracking-wide text-slate-400">Puesto</dt><dd class="mt-1 font-semibold text-slate-900">{{ $selectedSalaryHistory->puesto?->nombre ?? '—' }}</dd></div>
                                <div><dt class="text-xs font-bold uppercase tracking-wide text-slate-400">Departamento</dt><dd class="mt-1 font-semibold text-slate-900">{{ $selectedSalaryHistory->departamento?->nombre ?? '—' }}</dd></div>
                                <div><dt class="text-xs font-bold uppercase tracking-wide text-slate-400">Gerencia</dt><dd class="mt-1 font-semibold text-slate-900">{{ $selectedSalaryHistory->gerencia?->nombre ?? '—' }}</dd></div>
                                <div><dt class="text-xs font-bold uppercase tracking-wide text-slate-400">Gerencia organizacional</dt><dd class="mt-1 font-semibold text-slate-900">{{ $selectedSalaryHistory->gerenciaTrabajador?->nombre ?? '—' }}</dd></div>
                                <div><dt class="text-xs font-bold uppercase tracking-wide text-slate-400">Obra</dt><dd class="mt-1 font-semibold text-slate-900">{{ $selectedSalaryHistory->obra?->nombre ?? '—' }}</dd></div>
                                <div><dt class="text-xs font-bold uppercase tracking-wide text-slate-400">Salario base</dt><dd class="mt-1 font-semibold text-slate-900">${{ number_format((float) $selectedSalaryHistory->salario_base_vigente, 2) }}</dd></div>
                                <div><dt class="text-xs font-bold uppercase tracking-wide text-slate-400">Salario diario</dt><dd class="mt-1 font-semibold text-slate-900">${{ number_format((float) $selectedSalaryHistory->salario_diario_vigente, 2) }}</dd></div>
                                <div><dt class="text-xs font-bold uppercase tracking-wide text-slate-400">SDI</dt><dd class="mt-1 font-semibold text-slate-500">No registrado en la estructura actual</dd></div>
                                <div><dt class="text-xs font-bold uppercase tracking-wide text-slate-400">SBC</dt><dd class="mt-1 font-semibold text-slate-500">No registrado en la estructura actual</dd></div>
                                <div><dt class="text-xs font-bold uppercase tracking-wide text-slate-400">Salario mensual</dt><dd class="mt-1 font-semibold text-slate-500">No calculable con los datos disponibles</dd></div>
                                <div><dt class="text-xs font-bold uppercase tracking-wide text-slate-400">Registro patronal</dt><dd class="mt-1 font-semibold text-slate-900">{{ $selectedSalaryHistory->registro_patronal ?? '—' }}</dd></div>
                                <div><dt class="text-xs font-bold uppercase tracking-wide text-slate-400">Inicio de vigencia salarial</dt><dd class="mt-1 font-semibold text-slate-900">{{ $selectedSalaryHistory->inicio_vigencia_salarial?->format('d/m/Y') ?? '—' }}</dd></div>
                                <div><dt class="text-xs font-bold uppercase tracking-wide text-slate-400">Término del historial laboral</dt><dd class="mt-1 font-semibold text-slate-900">{{ $selectedSalaryHistory->fecha_fin?->format('d/m/Y') ?? 'Sin término' }}</dd></div>
                            </dl>
                        </section>

                        @if ($showSalaryForm && $canModifySalary)
                            <section class="rounded-2xl border border-red-100 bg-white p-5 shadow-sm sm:p-6">
                                <div>
                                    <h2 class="text-lg font-black text-slate-950">Modificar salario</h2>
                                    <p class="mt-1 text-sm text-slate-500">
                                        Salario anterior: base ${{ number_format((float) $selectedSalaryHistory->salario_base_vigente, 2) }}
                                        · diario ${{ number_format((float) $selectedSalaryHistory->salario_diario_vigente, 2) }}.
                                        El registro laboral no será modificado.
                                    </p>
                                </div>
                                <div class="mt-5 grid gap-4 sm:grid-cols-2">
                                    <label class="text-sm font-semibold text-slate-700">
                                        Nuevo salario base *
                                        <input type="number" min="0" step="0.01" wire:model="salaryForm.salario_base" class="mt-2 w-full rounded-xl border-slate-200 px-4 py-3 text-sm">
                                        @error('salaryForm.salario_base')<span class="mt-1 block text-xs font-medium text-red-700">{{ $message }}</span>@enderror
                                    </label>
                                    <label class="text-sm font-semibold text-slate-700">
                                        Nuevo salario diario *
                                        <input type="number" min="0" step="0.01" wire:model="salaryForm.salario_diario" class="mt-2 w-full rounded-xl border-slate-200 px-4 py-3 text-sm">
                                        @error('salaryForm.salario_diario')<span class="mt-1 block text-xs font-medium text-red-700">{{ $message }}</span>@enderror
                                    </label>
                                    <label class="text-sm font-semibold text-slate-700">
                                        Fecha efectiva *
                                        <input type="date" wire:model="salaryForm.fecha_efectiva" class="mt-2 w-full rounded-xl border-slate-200 px-4 py-3 text-sm">
                                        @error('salaryForm.fecha_efectiva')<span class="mt-1 block text-xs font-medium text-red-700">{{ $message }}</span>@enderror
                                    </label>
                                    <label class="text-sm font-semibold text-slate-700 sm:col-span-2">
                                        Motivo u observaciones
                                        <textarea wire:model="salaryForm.observaciones" rows="3" maxlength="2000" class="mt-2 w-full rounded-xl border-slate-200 px-4 py-3 text-sm"></textarea>
                                        @error('salaryForm.observaciones')<span class="mt-1 block text-xs font-medium text-red-700">{{ $message }}</span>@enderror
                                    </label>
                                </div>
                                <div class="mt-5 flex flex-wrap gap-3">
                                    <button type="button" wire:click="saveSalaryChange" wire:confirm="¿Confirmas el registro de este cambio salarial? El movimiento quedará en el historial y no podrá eliminarse desde la interfaz." class="rounded-xl bg-red-900 px-5 py-3 text-sm font-bold text-white shadow-md transition hover:bg-red-950">Confirmar cambio salarial</button>
                                    <button type="button" wire:click="cancelSalaryForm" class="rounded-xl border border-slate-200 px-5 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancelar</button>
                                </div>
                            </section>
                        @endif

                        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                            <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                                <h2 class="text-lg font-black text-slate-950">Historial de salarios</h2>
                                <p class="mt-1 text-sm text-slate-500">Cambios ordenados por fecha efectiva, del más reciente al más antiguo.</p>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="w-full text-left text-sm">
                                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                                        <tr><th class="px-5 py-4">Salario base anterior</th><th class="px-5 py-4">Salario diario anterior</th><th class="px-5 py-4">Salario base nuevo</th><th class="px-5 py-4">Salario diario nuevo</th><th class="px-5 py-4">Fecha efectiva</th><th class="px-5 py-4">Fecha de registro</th><th class="px-5 py-4">Registró</th><th class="px-5 py-4">Observaciones</th></tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @forelse ($salaryChanges as $change)
                                            <tr wire:key="salary-change-{{ $change->id }}">
                                                <td class="whitespace-nowrap px-5 py-4">${{ number_format((float) $change->salario_base_anterior, 2) }}</td>
                                                <td class="whitespace-nowrap px-5 py-4">${{ number_format((float) $change->salario_diario_anterior, 2) }}</td>
                                                <td class="whitespace-nowrap px-5 py-4 font-semibold text-slate-900">${{ number_format((float) $change->salario_base_nuevo, 2) }}</td>
                                                <td class="whitespace-nowrap px-5 py-4 font-semibold text-slate-900">${{ number_format((float) $change->salario_diario_nuevo, 2) }}</td>
                                                <td class="whitespace-nowrap px-5 py-4">{{ $change->fecha_efectiva?->format('d/m/Y') }}</td>
                                                <td class="whitespace-nowrap px-5 py-4">{{ $change->created_at?->format('d/m/Y H:i') }}</td>
                                                <td class="px-5 py-4">{{ $change->usuario?->name ?? '—' }}</td>
                                                <td class="px-5 py-4">{{ $change->observaciones ?: '—' }}</td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="8" class="px-5 py-10 text-center text-sm text-slate-500">No hay modificaciones salariales registradas.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    @else
                        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                            <div>
                                <p class="text-xs font-bold uppercase tracking-[0.2em] text-red-800">Nóminas</p>
                                <h1 class="mt-1 text-3xl font-black text-slate-950">Gestión Salarial</h1>
                                <p class="mt-2 text-sm text-slate-600">Consulta salarios vigentes y el historial de cada trabajador.</p>
                            </div>
                            <label class="flex items-center gap-3 text-sm font-medium text-slate-600">
                                Estado laboral
                                <select wire:model.live="salaryStatus" class="rounded-lg border-slate-200 bg-white px-3 py-2 text-sm">
                                    <option value="activos">Activos</option>
                                    <option value="bajas">Bajas</option>
                                    <option value="todos">Todos</option>
                                </select>
                            </label>
                        </div>
                        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                            <div class="border-b border-slate-100 p-5">
                                <input type="search" wire:model.live.debounce.300ms="search" placeholder="Buscar nombre, NT, NSS, CURP, obra o puesto" class="w-full max-w-xl rounded-xl border-slate-200 bg-slate-50 px-4 py-3 text-sm focus:border-red-800 focus:ring-red-800">
                            </div>
                            <div class="overflow-x-auto">
                                <table class="w-full text-left text-sm">
                                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                                        <tr><th class="px-5 py-4">Nombre</th><th class="px-5 py-4">NT</th><th class="px-5 py-4">Puesto</th><th class="px-5 py-4">Departamento</th><th class="px-5 py-4">Obra</th><th class="px-5 py-4">Salario diario</th><th class="px-5 py-4">Estado</th><th class="px-5 py-4">Acciones</th></tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @forelse ($salaryWorkers as $history)
                                            <tr wire:key="salary-directory-{{ $history->id }}" class="hover:bg-slate-50/70">
                                                <td class="whitespace-nowrap px-5 py-4 font-semibold text-slate-900">{{ $history->trabajador?->nombre }} {{ $history->trabajador?->apellido_paterno }} {{ $history->trabajador?->apellido_materno }}</td>
                                                <td class="px-5 py-4">{{ $history->trabajador?->nt ?? '—' }}</td>
                                                <td class="px-5 py-4">{{ $history->puesto?->nombre ?? '—' }}</td>
                                                <td class="px-5 py-4">{{ $history->departamento?->nombre ?? '—' }}</td>
                                                <td class="px-5 py-4">{{ $history->obra?->nombre ?? '—' }}</td>
                                                <td class="whitespace-nowrap px-5 py-4 font-semibold">${{ number_format((float) $history->salario_diario_vigente, 2) }}</td>
                                                <td class="px-5 py-4"><span class="inline-flex rounded-full px-2.5 py-1 text-xs font-bold {{ $history->estaVigente() ? 'bg-green-50 text-green-700' : 'bg-slate-100 text-slate-600' }}">{{ $history->estaVigente() ? 'Activo' : 'Baja' }}</span></td>
                                                <td class="px-5 py-4"><button type="button" wire:click="showSalaryDetail({{ $history->id }})" class="rounded-lg bg-red-900 px-3 py-2 text-xs font-bold text-white hover:bg-red-950">Detalle salarial</button></td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="8" class="px-5 py-12 text-center text-sm text-slate-500">No hay trabajadores para los filtros seleccionados.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                            <div class="border-t border-slate-100 px-5 py-4">{{ $salaryWorkers->links() }}</div>
                        </section>
                    @endif
                @endif

                @if ($section === 'bajas' && $terminatedWorkers)
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-[0.2em] text-red-800">Trabajadores</p>
                            <h1 class="mt-1 text-3xl font-black text-slate-950">Bajas laborales</h1>
                        </div>
                        <div class="flex flex-wrap items-center gap-4">
                            @if ($canRegisterTermination)
                                <button
                                    type="button"
                                    wire:click="openTerminationForm"
                                    class="rounded-xl bg-red-900 px-5 py-3 text-sm font-bold text-white shadow-md transition hover:bg-red-950"
                                >
                                    Registrar baja
                                </button>
                            @endif
                            <label class="flex items-center gap-3 text-sm font-medium text-slate-600">
                                Mostrar
                                <select wire:model.live="perPage" class="rounded-lg border-slate-200 bg-white px-3 py-2 text-sm">
                                    <option value="10">10</option><option value="25">25</option><option value="50">50</option><option value="100">100</option>
                                </select>
                            </label>
                        </div>
                    </div>

                    @if ($showTerminationForm && $canRegisterTermination)
                        <section class="rounded-2xl border border-red-100 bg-white p-5 shadow-sm sm:p-6">
                            <div class="flex items-start justify-between gap-4">
                                <div>
                                    <h2 class="text-lg font-black text-slate-950">Registrar baja laboral</h2>
                                    <p class="mt-1 text-sm text-slate-500">Selecciona el movimiento vigente. El expediente y los movimientos anteriores se conservarán.</p>
                                </div>
                                <button
                                    type="button"
                                    wire:click="cancelTerminationForm"
                                    class="rounded-lg border border-slate-200 px-3 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50"
                                >
                                    Cerrar
                                </button>
                            </div>

                            <form wire:submit="registerTermination" class="mt-5 space-y-5">
                                <div>
                                    <label for="termination-history" class="block text-sm font-semibold text-slate-700">
                                        Trabajador laboralmente activo *
                                    </label>
                                    <select
                                        id="termination-history"
                                        wire:model.live="terminationForm.historial_id"
                                        required
                                        class="mt-2 w-full rounded-xl border-slate-200 px-4 py-3 text-sm"
                                    >
                                        <option value="">Selecciona un movimiento...</option>
                                        @foreach ($terminationCandidates as $candidate)
                                            <option value="{{ $candidate->id }}">
                                                {{ $candidate->trabajador?->nt }}
                                                ·
                                                {{ trim(implode(' ', array_filter([
                                                    $candidate->trabajador?->nombre,
                                                    $candidate->trabajador?->apellido_paterno,
                                                    $candidate->trabajador?->apellido_materno,
                                                ]))) }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('terminationForm.historial_id')
                                        <p class="mt-1 text-xs text-red-700">{{ $message }}</p>
                                    @enderror
                                    @if ($terminationCandidates->isEmpty())
                                        <p class="mt-2 text-sm text-slate-500">No hay movimientos laborales activos disponibles para dar de baja.</p>
                                    @endif
                                </div>

                                @if ($selectedTerminationHistory)
                                    <dl class="grid gap-3 rounded-2xl border border-slate-200 bg-slate-50 p-4 sm:grid-cols-2 xl:grid-cols-3">
                                        <div>
                                            <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">NT</dt>
                                            <dd class="mt-1 text-sm font-semibold text-slate-900">{{ $selectedTerminationHistory->trabajador?->nt ?? '—' }}</dd>
                                        </div>
                                        <div>
                                            <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Nombre completo</dt>
                                            <dd class="mt-1 text-sm font-semibold text-slate-900">{{ $selectedTerminationHistory->trabajador?->nombre }} {{ $selectedTerminationHistory->trabajador?->apellido_paterno }} {{ $selectedTerminationHistory->trabajador?->apellido_materno }}</dd>
                                        </div>
                                        <div>
                                            <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Gerencia organizacional</dt>
                                            <dd class="mt-1 text-sm font-semibold text-slate-900">{{ $selectedTerminationHistory->gerenciaTrabajador?->nombre ?? $selectedTerminationHistory->gerencia?->nombre ?? '—' }}</dd>
                                        </div>
                                        <div>
                                            <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Departamento</dt>
                                            <dd class="mt-1 text-sm font-semibold text-slate-900">{{ $selectedTerminationHistory->departamento?->nombre ?? '—' }}</dd>
                                        </div>
                                        <div>
                                            <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Puesto</dt>
                                            <dd class="mt-1 text-sm font-semibold text-slate-900">{{ $selectedTerminationHistory->puesto?->nombre ?? '—' }}</dd>
                                        </div>
                                        <div>
                                            <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Obra</dt>
                                            <dd class="mt-1 text-sm font-semibold text-slate-900">{{ $selectedTerminationHistory->obra?->nombre ?? '—' }}</dd>
                                        </div>
                                        <div>
                                            <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Fecha de ingreso</dt>
                                            <dd class="mt-1 text-sm font-semibold text-slate-900">{{ $selectedTerminationHistory->fecha_inicio?->format('d/m/Y') ?? '—' }}</dd>
                                        </div>
                                    </dl>
                                @endif

                                <div class="max-w-sm">
                                    <label for="termination-date" class="block text-sm font-semibold text-slate-700">
                                        Fecha de baja *
                                    </label>
                                    <input
                                        id="termination-date"
                                        type="date"
                                        wire:model="terminationForm.fecha_baja"
                                        min="{{ $selectedTerminationHistory?->fecha_inicio?->format('Y-m-d') }}"
                                        @disabled(! $selectedTerminationHistory)
                                        required
                                        class="mt-2 w-full rounded-xl border-slate-200 px-4 py-3 text-sm disabled:cursor-not-allowed disabled:bg-slate-100"
                                    >
                                    @error('terminationForm.fecha_baja')
                                        <p class="mt-1 text-xs text-red-700">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="flex justify-end gap-3 border-t border-slate-100 pt-4">
                                    <button
                                        type="button"
                                        wire:click="cancelTerminationForm"
                                        class="rounded-xl border border-slate-200 px-5 py-3 text-sm font-bold text-slate-700 hover:bg-slate-50"
                                    >
                                        Cancelar
                                    </button>
                                    <button
                                        type="submit"
                                        @disabled(! $selectedTerminationHistory)
                                        class="rounded-xl bg-red-900 px-5 py-3 text-sm font-bold text-white shadow-md hover:bg-red-950 disabled:cursor-not-allowed disabled:opacity-50"
                                    >
                                        Confirmar baja
                                    </button>
                                </div>
                            </form>
                        </section>
                    @endif

                    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                        <div class="border-b border-slate-100 p-5">
                            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Buscar nombre, NT, NSS, CURP, obra o puesto" class="w-full max-w-xl rounded-xl border-slate-200 bg-slate-50 px-4 py-3 text-sm focus:border-red-800 focus:ring-red-800">
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                                    <tr>
                                        <th class="px-5 py-4">#</th><th class="px-5 py-4">Nombre</th><th class="px-5 py-4">NT</th><th class="px-5 py-4">Gerencia organizacional</th><th class="px-5 py-4">Puesto</th><th class="px-5 py-4">Fecha de baja</th><th class="px-5 py-4">Estado</th><th class="px-5 py-4">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @forelse ($terminatedWorkers as $history)
                                        <tr wire:key="payroll-terminated-{{ $history->id }}" class="hover:bg-slate-50/70">
                                            <td class="px-5 py-4 text-slate-500">{{ $terminatedWorkers->firstItem() + $loop->index }}</td>
                                            <td class="px-5 py-4 font-semibold text-slate-900">{{ $history->trabajador?->nombre }} {{ $history->trabajador?->apellido_paterno }} {{ $history->trabajador?->apellido_materno }}</td>
                                            <td class="px-5 py-4">{{ $history->trabajador?->nt }}</td>
                                            <td class="px-5 py-4">{{ $history->gerenciaTrabajador?->nombre ?? $history->gerencia?->nombre ?? '—' }}</td>
                                            <td class="px-5 py-4">{{ $history->puesto?->nombre ?? '—' }}</td>
                                            <td class="px-5 py-4">{{ $history->fecha_fin?->format('d/m/Y') ?? '—' }}</td>
                                            <td class="px-5 py-4">
                                                @php
                                                    $terminationStatus = $history->activo
                                                        ? 'Vencido'
                                                        : ($history->fecha_fin ? 'Baja' : 'Inactivo');
                                                @endphp
                                                <span class="inline-flex rounded-full px-3 py-1 text-xs font-bold {{ $terminationStatus === 'Baja' ? 'bg-red-50 text-red-800' : 'bg-slate-100 text-slate-700' }}">
                                                    {{ $terminationStatus }}
                                                </span>
                                            </td>
                                            <td class="px-5 py-4">
                                                @if ($history->trabajador && auth()->user()->can('view', $history->trabajador))
                                                    <a href="{{ route('trabajadores.expediente', $history->trabajador) }}" class="inline-flex rounded-lg bg-red-900 px-3 py-2 text-xs font-bold text-white hover:bg-red-950">Ver expediente</a>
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

                @if ($section === 'incapacidades' && $incapacities)
                    <div class="flex items-end justify-between">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-[0.2em] text-red-800">Salud laboral</p>
                            <h1 class="mt-1 text-3xl font-black text-slate-950">Incapacidades</h1>
                        </div>
                        @if ($canCreateIncapacity)
                            <button type="button" wire:click="createIncapacity" class="rounded-xl bg-red-900 px-5 py-3 text-sm font-bold text-white shadow-md hover:bg-red-950">Nueva incapacidad</button>
                        @endif
                    </div>

                    @if ($showIncapacityForm)
                        <section class="rounded-2xl border border-red-100 bg-white p-6 shadow-sm">
                            <div class="mb-5 flex items-center justify-between">
                                <h2 class="text-lg font-black text-slate-950">{{ $editingIncapacityId ? 'Editar incapacidad' : 'Registrar incapacidad' }}</h2>
                                <button type="button" wire:click="cancelIncapacityForm" class="text-sm font-semibold text-slate-500 hover:text-slate-900">Cerrar</button>
                            </div>
                            <form wire:submit="saveIncapacity" class="grid grid-cols-2 gap-5">
                                <div>
                                    <label class="text-sm font-semibold text-slate-700">Trabajador</label>
                                    <select wire:model="incapacityForm.trabajador_id" class="mt-2 w-full rounded-xl border-slate-200 px-4 py-3 text-sm">
                                        <option value="">Seleccionar trabajador</option>
                                        @foreach ($incapacityWorkers as $worker)
                                            <option value="{{ $worker->id }}">{{ $worker->nt }} · {{ $worker->nombre }} {{ $worker->apellido_paterno }}</option>
                                        @endforeach
                                    </select>
                                    @error('incapacityForm.trabajador_id')<p class="mt-1 text-xs text-red-700">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label class="text-sm font-semibold text-slate-700">Tipo</label>
                                    <input type="text" maxlength="50" wire:model="incapacityForm.tipo" class="mt-2 w-full rounded-xl border-slate-200 px-4 py-3 text-sm">
                                    @error('incapacityForm.tipo')<p class="mt-1 text-xs text-red-700">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label class="text-sm font-semibold text-slate-700">Fecha de inicio</label>
                                    <input type="date" wire:model="incapacityForm.fecha_inicio" class="mt-2 w-full rounded-xl border-slate-200 px-4 py-3 text-sm">
                                    @error('incapacityForm.fecha_inicio')<p class="mt-1 text-xs text-red-700">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label class="text-sm font-semibold text-slate-700">Fecha de término</label>
                                    <input type="date" wire:model="incapacityForm.fecha_termino" class="mt-2 w-full rounded-xl border-slate-200 px-4 py-3 text-sm">
                                    @error('incapacityForm.fecha_termino')<p class="mt-1 text-xs text-red-700">{{ $message }}</p>@enderror
                                </div>
                                <div class="col-span-2 flex justify-end gap-3">
                                    <button type="button" wire:click="cancelIncapacityForm" class="rounded-xl border border-slate-200 px-5 py-3 text-sm font-bold text-slate-700 hover:bg-slate-50">Cancelar</button>
                                    <button type="submit" class="rounded-xl bg-red-900 px-5 py-3 text-sm font-bold text-white hover:bg-red-950">Guardar incapacidad</button>
                                </div>
                            </form>
                        </section>
                    @endif

                    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                        <div class="border-b border-slate-100 p-5">
                            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Buscar trabajador, NT, NSS, CURP o tipo" class="w-full max-w-xl rounded-xl border-slate-200 bg-slate-50 px-4 py-3 text-sm focus:border-red-800 focus:ring-red-800">
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                                    <tr><th class="px-5 py-4">Trabajador</th><th class="px-5 py-4">NT</th><th class="px-5 py-4">Tipo</th><th class="px-5 py-4">Fecha inicio</th><th class="px-5 py-4">Fecha término</th><th class="px-5 py-4">Duración</th><th class="px-5 py-4">Estado</th><th class="px-5 py-4">Acciones</th></tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @forelse ($incapacities as $incapacity)
                                        <tr wire:key="incapacity-{{ $incapacity->id }}">
                                            <td class="px-5 py-4 font-semibold text-slate-900">{{ $incapacity->trabajador?->nombre }} {{ $incapacity->trabajador?->apellido_paterno }} {{ $incapacity->trabajador?->apellido_materno }}</td>
                                            <td class="px-5 py-4">{{ $incapacity->trabajador?->nt ?? '—' }}</td>
                                            <td class="px-5 py-4">{{ $incapacity->tipo }}</td>
                                            <td class="px-5 py-4">{{ $incapacity->fecha_inicio?->format('d/m/Y') }}</td>
                                            <td class="px-5 py-4">{{ $incapacity->fecha_termino?->format('d/m/Y') }}</td>
                                            <td class="px-5 py-4">{{ $incapacity->duracion_dias }} días</td>
                                            <td class="px-5 py-4">
                                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-bold {{ $incapacity->estado_calculado === 'Vigente' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-700' }}">{{ $incapacity->estado_calculado }}</span>
                                            </td>
                                            <td class="px-5 py-4">
                                                <div class="flex items-center gap-3">
                                                    @if ($incapacity->trabajador && auth()->user()->can('view', $incapacity->trabajador))
                                                        <a href="{{ route('trabajadores.expediente', $incapacity->trabajador) }}" class="text-xs font-bold text-red-800 hover:text-red-950">Expediente</a>
                                                    @endif
                                                    @can('update', $incapacity)
                                                        <button type="button" wire:click="editIncapacity({{ $incapacity->id }})" class="text-xs font-bold text-slate-600 hover:text-slate-950">Editar</button>
                                                    @endcan
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="8" class="px-5 py-12 text-center text-sm text-slate-500">No hay incapacidades para mostrar.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <div class="border-t border-slate-100 px-5 py-4">{{ $incapacities->links() }}</div>
                    </section>
                @endif

                @if ($section === 'historial-incapacidades' && $incapacityHistory)
                    <div class="flex flex-wrap items-end justify-between gap-4">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-[0.2em] text-red-800">Salud laboral</p>
                            <h1 class="mt-1 text-3xl font-black text-slate-950">Historial de incapacidades</h1>
                            <p class="mt-2 text-sm text-slate-600">Registros finalizados conservados en el expediente del trabajador.</p>
                        </div>
                        <label class="flex items-center gap-3 text-sm font-medium text-slate-600">
                            Mostrar
                            <select wire:model.live="perPage" class="rounded-lg border-slate-200 bg-white px-3 py-2 text-sm">
                                @foreach ([10, 25, 50, 100] as $size)
                                    <option value="{{ $size }}">{{ $size }}</option>
                                @endforeach
                            </select>
                        </label>
                    </div>

                    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                        <div class="flex flex-wrap gap-4 border-b border-slate-100 p-5">
                            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Buscar por NT, nombre o CURP" class="w-full max-w-xl rounded-xl border-slate-200 bg-slate-50 px-4 py-3 text-sm focus:border-red-800 focus:ring-red-800">
                            <select wire:model.live="incapacitiesPeriod" class="rounded-xl border-slate-200 bg-white px-4 py-3 text-sm">
                                <option value="12-months">Últimos 12 meses</option>
                                <option value="all">Todos</option>
                            </select>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                                    <tr><th class="px-5 py-4">Trabajador</th><th class="px-5 py-4">NT</th><th class="px-5 py-4">Tipo</th><th class="px-5 py-4">Fecha inicio</th><th class="px-5 py-4">Fecha término</th><th class="px-5 py-4">Duración</th><th class="px-5 py-4">Estado</th><th class="px-5 py-4">Acciones</th></tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @forelse ($incapacityHistory as $incapacity)
                                        <tr wire:key="incapacity-history-{{ $incapacity->id }}">
                                            <td class="px-5 py-4 font-semibold text-slate-900">{{ $incapacity->trabajador?->nombre }} {{ $incapacity->trabajador?->apellido_paterno }} {{ $incapacity->trabajador?->apellido_materno }}</td>
                                            <td class="px-5 py-4">{{ $incapacity->trabajador?->nt ?? '—' }}</td>
                                            <td class="px-5 py-4">{{ $incapacity->tipo }}</td>
                                            <td class="px-5 py-4">{{ $incapacity->fecha_inicio?->format('d/m/Y') }}</td>
                                            <td class="px-5 py-4">{{ $incapacity->fecha_termino?->format('d/m/Y') }}</td>
                                            <td class="px-5 py-4">{{ $incapacity->duracion_dias }} días</td>
                                            <td class="px-5 py-4"><span class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-700">Finalizada</span></td>
                                            <td class="px-5 py-4">
                                                @if ($incapacity->trabajador && auth()->user()->can('view', $incapacity->trabajador))
                                                    <a href="{{ route('trabajadores.expediente', $incapacity->trabajador) }}" class="text-xs font-bold text-red-800 hover:text-red-950">Expediente</a>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="8" class="px-5 py-12 text-center text-sm text-slate-500">No hay incapacidades finalizadas para mostrar.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <div class="border-t border-slate-100 px-5 py-4">{{ $incapacityHistory->links() }}</div>
                    </section>
                @endif
            </main>
        </section>
    </div>
</div>
