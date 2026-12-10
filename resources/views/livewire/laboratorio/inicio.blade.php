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
                    <h2 class="mt-1 text-2xl font-black text-slate-950">Laboratorio</h2>
                    <div class="mt-3 h-1 w-12 rounded-full bg-red-800"></div>
                </div>
            </div>

            <nav class="flex-1 space-y-1.5 px-4 py-6">
                @foreach (['inicio' => 'Inicio'] as $key => $label)
                    <button type="button" wire:click="openSection('{{ $key }}')" class="{{ $section === $key ? 'flex w-full items-center gap-3 rounded-xl bg-red-900 px-4 py-3 text-left text-sm font-semibold text-white shadow-md shadow-red-900/15' : 'flex w-full items-center gap-3 rounded-xl px-4 py-3 text-left text-sm font-medium text-slate-600 transition hover:bg-red-50 hover:text-red-900' }}">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg {{ $section === $key ? 'bg-white/10' : 'bg-slate-100' }}">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 11.5 12 4l9 7.5M5 10v10h14V10M9 20v-6h6v6" /></svg>
                        </span>
                        {{ $label }}
                    </button>
                @endforeach

                @if ($canViewWorkers)
                    <p class="px-4 pb-1 pt-5 text-xs font-bold uppercase tracking-[0.18em] text-slate-400">Expedientes</p>
                    <button type="button" wire:click="openSection('expedientes')" class="{{ $section === 'expedientes' ? 'flex w-full items-center gap-3 rounded-xl bg-red-900 px-4 py-3 text-left text-sm font-semibold text-white shadow-md shadow-red-900/15' : 'flex w-full items-center gap-3 rounded-xl px-4 py-3 text-left text-sm font-medium text-slate-600 transition hover:bg-red-50 hover:text-red-900' }}">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg {{ $section === 'expedientes' ? 'bg-white/10' : 'bg-slate-100' }}">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7 3h7l5 5v13H5V3h2Zm6 1v5h5M8 13h8m-8 4h8" /></svg>
                        </span>
                        Expedientes
                    </button>
                @endif

                @if ($canViewEvaluations)
                    <button type="button" wire:click="openSection('evaluaciones')" class="{{ $section === 'evaluaciones' ? 'flex w-full items-center gap-3 rounded-xl bg-red-900 px-4 py-3 text-left text-sm font-semibold text-white shadow-md shadow-red-900/15' : 'flex w-full items-center gap-3 rounded-xl px-4 py-3 text-left text-sm font-medium text-slate-600 transition hover:bg-red-50 hover:text-red-900' }}">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg {{ $section === 'evaluaciones' ? 'bg-white/10' : 'bg-slate-100' }}">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 4h8M8 8h8m-8 4h5m-8 8h14V3H5v17Z" /></svg>
                        </span>
                        Evaluaciones
                    </button>
                @endif

                @can('viewAny', \App\Models\Clinico::class)
                    <button
                        type="button"
                        wire:click="openSection('reportes')"
                        class="{{ $section === 'reportes'
                            ? 'flex w-full items-center gap-3 rounded-xl bg-red-900 px-4 py-3 text-left text-sm font-semibold text-white shadow-md shadow-red-900/15'
                            : 'flex w-full items-center gap-3 rounded-xl px-4 py-3 text-left text-sm font-medium text-slate-600 transition hover:bg-red-50 hover:text-red-900' }}"
                    >
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg {{ $section === 'reportes' ? 'bg-white/10' : 'bg-slate-100' }}">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5 4h14v16H5zM8 8h8M8 12h8m-8 4h5" /></svg>
                        </span>
                        Reportes
                    </button>
                @endcan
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
                <p class="mt-1 text-sm font-medium text-slate-500">Laboratorio</p>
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
                        <p class="mt-2 text-sm text-slate-600">Consulta de expedientes y evaluaciones clínicas registradas.</p>
                    </div>

                    <div class="grid grid-cols-3 gap-5">
                        @if ($workerCount !== null)
                            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
                                <p class="text-xs font-bold uppercase tracking-[0.18em] text-slate-400">Trabajadores registrados</p>
                                <p class="mt-3 text-3xl font-black text-slate-950">{{ number_format($workerCount) }}</p>
                            </div>
                        @endif
                        @if ($evaluationCount !== null)
                            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
                                <p class="text-xs font-bold uppercase tracking-[0.18em] text-slate-400">Evaluaciones clínicas</p>
                                <p class="mt-3 text-3xl font-black text-slate-950">{{ number_format($evaluationCount) }}</p>
                            </div>
                        @endif
                        @if ($currentIncapacityCount !== null)
                            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
                                <p class="text-xs font-bold uppercase tracking-[0.18em] text-slate-400">Incapacidades vigentes</p>
                                <p class="mt-3 text-3xl font-black text-slate-950">{{ number_format($currentIncapacityCount) }}</p>
                            </div>
                        @endif
                    </div>

                    @if ($canViewEvaluations)
                        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-5">
                                <div>
                                    <h2 class="text-lg font-black text-slate-950">Evaluaciones clínicas recientes</h2>
                                    <p class="mt-1 text-sm text-slate-500">Registros más recientes en el expediente clínico existente.</p>
                                </div>
                                <button type="button" wire:click="openSection('evaluaciones')" class="text-sm font-bold text-red-800 hover:text-red-950">Evaluaciones</button>
                            </div>
                            <div class="divide-y divide-slate-100">
                                @forelse ($recentEvaluations as $evaluation)
                                    <div class="flex items-center justify-between gap-4 px-6 py-4">
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-semibold text-slate-900">{{ $evaluation->trabajador?->nombre }} {{ $evaluation->trabajador?->apellido_paterno }} {{ $evaluation->trabajador?->apellido_materno }}</p>
                                            <p class="mt-1 text-xs text-slate-500">{{ $evaluation->trabajador?->nt }} · {{ $evaluation->tipo_examen }}</p>
                                        </div>
                                        <div class="shrink-0 text-right">
                                            <p class="text-xs font-semibold text-slate-600">{{ $evaluation->fecha_evaluacion?->format('d/m/Y') }}</p>
                                            @if ($evaluation->trabajador && auth()->user()->can('view', $evaluation->trabajador))
                                                <div class="mt-2 flex flex-wrap justify-end gap-x-3 gap-y-1">
                                                    <a
                                                        href="{{ route('trabajadores.expediente', [
                                                            'trabajador' => $evaluation->trabajador,
                                                            'seccion' => 'evaluaciones-clinicas',
                                                            'origen' => 'laboratorio',
                                                            'evaluacion' => $evaluation->id,
                                                        ]) }}"
                                                        class="text-xs font-bold text-red-800 hover:text-red-950"
                                                    >Ver evaluación</a>
                                                    <a
                                                        href="{{ route('trabajadores.expediente', [
                                                            'trabajador' => $evaluation->trabajador,
                                                            'origen' => 'laboratorio',
                                                        ]) }}"
                                                        class="text-xs font-bold text-red-800 hover:text-red-950"
                                                    >Abrir expediente</a>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                @empty
                                    <p class="px-6 py-8 text-sm text-slate-500">No hay evaluaciones clínicas registradas.</p>
                                @endforelse
                            </div>
                        </section>
                    @endif
                @endif

                @if ($section === 'expedientes' && $workers)
                    <div class="flex items-end justify-between gap-6">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-[0.2em] text-red-800">Trabajadores</p>
                            <h1 class="mt-1 text-3xl font-black text-slate-950">Expedientes</h1>
                        </div>
                        <label class="flex items-center gap-3 text-sm font-medium text-slate-600">
                            Mostrar
                            <select wire:model.live="perPage" class="rounded-lg border-slate-300 text-sm focus:border-red-800 focus:ring-red-800">
                                @foreach ([10, 25, 50, 100] as $size)
                                    <option value="{{ $size }}">{{ $size }}</option>
                                @endforeach
                            </select>
                            registros
                        </label>
                    </div>

                    <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
                        <label for="worker-search" class="mb-2 block text-sm font-semibold text-slate-700">Buscar trabajador</label>
                        <input id="worker-search" type="search" wire:model.live.debounce.300ms="search" placeholder="Nombre, apellido, NT, NSS o CURP" class="w-full rounded-xl border-slate-300 text-sm focus:border-red-800 focus:ring-red-800">
                    </div>

                    <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                        <table class="min-w-full divide-y divide-slate-200">
                            <thead class="bg-slate-50">
                                <tr class="text-left text-xs font-bold uppercase tracking-wide text-slate-500">
                                    <th class="px-5 py-4">#</th>
                                    <th class="px-5 py-4">Nombre</th>
                                    <th class="px-5 py-4">NT</th>
                                    <th class="px-5 py-4">NSS</th>
                                    <th class="px-5 py-4">Tipo de sangre</th>
                                    <th class="px-5 py-4">Disponibilidad</th>
                                    @if ($canViewEvaluations)<th class="px-5 py-4">Evaluaciones</th>@endif
                                    <th class="px-5 py-4">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse ($workers as $worker)
                                    <tr class="text-sm text-slate-700">
                                        <td class="px-5 py-4">{{ $workers->firstItem() + $loop->index }}</td>
                                        <td class="px-5 py-4 font-semibold text-slate-900">{{ $worker->nombre }} {{ $worker->apellido_paterno }} {{ $worker->apellido_materno }}</td>
                                        <td class="px-5 py-4">{{ $worker->nt }}</td>
                                        <td class="px-5 py-4">{{ $worker->nss ?: '—' }}</td>
                                        <td class="px-5 py-4"><span class="rounded-full bg-red-50 px-3 py-1 text-xs font-bold text-red-900">{{ $worker->tipoSangre?->nombre ?? '—' }}</span></td>
                                        <td class="px-5 py-4">
                                            @php
                                                $availability = $worker->disponibilidadLaboral();
                                                $availabilityLabel = $availability === 'Próximo inicio laboral' ? 'No disponible' : $availability;
                                            @endphp
                                            <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-bold {{ $availabilityLabel === 'Incapacitado' ? 'bg-amber-100 text-amber-900' : ($availabilityLabel === 'Disponible' ? 'bg-emerald-50 text-emerald-800' : 'bg-slate-100 text-slate-700') }}">{{ $availabilityLabel }}</span>
                                        </td>
                                        @if ($canViewEvaluations)<td class="px-5 py-4">{{ $worker->evaluaciones_clinicas_count }}</td>@endif
                                        <td class="px-5 py-4">
                                            @if (auth()->user()->can('view', $worker))
                                                <a href="{{ route('trabajadores.expediente', ['trabajador' => $worker, 'origen' => 'laboratorio']) }}" class="font-bold text-red-800 hover:text-red-950">Abrir expediente</a>
                                            @else
                                                <span class="text-slate-400">Sin permiso</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="{{ $canViewEvaluations ? 8 : 7 }}" class="px-5 py-10 text-center text-sm text-slate-500">No se encontraron trabajadores.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                        <div class="border-t border-slate-100 px-5 py-4">{{ $workers->links() }}</div>
                    </div>
                @endif

                @if ($section === 'evaluaciones' && $evaluations)
                    <div class="flex items-end justify-between gap-6">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-[0.2em] text-red-800">Clinico</p>
                            <h1 class="mt-1 text-3xl font-black text-slate-950">Evaluaciones clínicas</h1>
                        </div>
                        <div class="flex items-center gap-4">
                            <label class="flex items-center gap-3 text-sm font-medium text-slate-600">
                                Mostrar
                                <select wire:model.live="perPage" class="rounded-lg border-slate-300 text-sm focus:border-red-800 focus:ring-red-800">
                                    @foreach ([10, 25, 50, 100] as $size)
                                        <option value="{{ $size }}">{{ $size }}</option>
                                    @endforeach
                                </select>
                            </label>
                            @if ($canCreateEvaluations)
                                <button type="button" wire:click="createEvaluation" class="rounded-xl bg-red-900 px-5 py-3 text-sm font-bold text-white shadow-md shadow-red-900/15 hover:bg-red-950">Nueva evaluación</button>
                            @endif
                        </div>
                    </div>

                    <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
                        <label for="evaluation-search" class="mb-2 block text-sm font-semibold text-slate-700">Buscar evaluación o trabajador</label>
                        <input id="evaluation-search" type="search" wire:model.live.debounce.300ms="search" placeholder="Nombre, apellido, NT, NSS, CURP o tipo de examen" class="w-full rounded-xl border-slate-300 text-sm focus:border-red-800 focus:ring-red-800">
                    </div>

                    @if ($showEvaluationForm)
                        <form wire:submit="saveEvaluation" class="space-y-6 rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-xs font-bold uppercase tracking-[0.2em] text-red-800">Clinico</p>
                                    <h2 class="mt-1 text-xl font-black text-slate-950">{{ $editingEvaluationId === null ? 'Registrar evaluación' : 'Editar evaluación' }}</h2>
                                </div>
                                <button type="button" wire:click="cancelEvaluationForm" class="text-sm font-semibold text-slate-500 hover:text-slate-800">Cancelar</button>
                            </div>

                            <div class="grid grid-cols-3 gap-5">
                                <label class="block text-sm font-semibold text-slate-700">
                                    Trabajador
                                    <select wire:model="evaluationForm.trabajador_id" required class="mt-2 w-full rounded-lg border-slate-300 text-sm focus:border-red-800 focus:ring-red-800">
                                        <option value="">Selecciona un trabajador</option>
                                        @foreach ($evaluationWorkers as $worker)
                                            <option value="{{ $worker->id }}">{{ $worker->nt }} · {{ $worker->nombre }} {{ $worker->apellido_paterno }} {{ $worker->apellido_materno }}</option>
                                        @endforeach
                                    </select>
                                    @error('evaluationForm.trabajador_id')<span class="mt-1 block text-xs text-red-700">{{ $message }}</span>@enderror
                                </label>
                                <label class="block text-sm font-semibold text-slate-700">
                                    Fecha de evaluación
                                    <input type="date" wire:model="evaluationForm.fecha_evaluacion" required class="mt-2 w-full rounded-lg border-slate-300 text-sm focus:border-red-800 focus:ring-red-800">
                                    @error('evaluationForm.fecha_evaluacion')<span class="mt-1 block text-xs text-red-700">{{ $message }}</span>@enderror
                                </label>
                                @foreach ($textFields as $field => $label)
                                    <label class="block text-sm font-semibold text-slate-700">
                                        {{ $label }}
                                        <input type="text" wire:model="evaluationForm.{{ $field }}" @if (in_array($field, ['tipo_examen', 'tas', 'tad'], true)) required @endif class="mt-2 w-full rounded-lg border-slate-300 text-sm focus:border-red-800 focus:ring-red-800">
                                        @error('evaluationForm.'.$field)<span class="mt-1 block text-xs text-red-700">{{ $message }}</span>@enderror
                                    </label>
                                @endforeach
                                @foreach ($numericFields as $field => $label)
                                    <label class="block text-sm font-semibold text-slate-700">
                                        {{ $label }}
                                        <input type="number" step="0.01" wire:model="evaluationForm.{{ $field }}" required class="mt-2 w-full rounded-lg border-slate-300 text-sm focus:border-red-800 focus:ring-red-800">
                                        @error('evaluationForm.'.$field)<span class="mt-1 block text-xs text-red-700">{{ $message }}</span>@enderror
                                    </label>
                                @endforeach
                            </div>

                            <div class="grid grid-cols-5 gap-4">
                                @foreach ($booleanFields as $field => $label)
                                    <label class="flex items-center gap-3 rounded-xl border border-slate-200 p-3 text-sm font-medium text-slate-700">
                                        <input type="checkbox" wire:model="evaluationForm.{{ $field }}" class="rounded border-slate-300 text-red-900 focus:ring-red-800">
                                        {{ $label }}
                                    </label>
                                @endforeach
                            </div>

                            <div class="grid grid-cols-2 gap-5">
                                <label class="block text-sm font-semibold text-slate-700">
                                    Radiografía (texto)
                                    <textarea wire:model="evaluationForm.radiografia" rows="3" class="mt-2 w-full rounded-lg border-slate-300 text-sm focus:border-red-800 focus:ring-red-800"></textarea>
                                </label>
                                <label class="block text-sm font-semibold text-slate-700">
                                    Descripción
                                    <textarea wire:model="evaluationForm.descripcion" rows="3" class="mt-2 w-full rounded-lg border-slate-300 text-sm focus:border-red-800 focus:ring-red-800"></textarea>
                                </label>
                            </div>

                            <div class="flex justify-end">
                                <button type="submit" class="rounded-xl bg-red-900 px-6 py-3 text-sm font-bold text-white shadow-md shadow-red-900/15 hover:bg-red-950">Guardar evaluación</button>
                            </div>
                        </form>
                    @endif

                    <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                        <table class="min-w-full divide-y divide-slate-200">
                            <thead class="bg-slate-50">
                                <tr class="text-left text-xs font-bold uppercase tracking-wide text-slate-500">
                                    <th class="px-5 py-4">Trabajador</th>
                                    <th class="px-5 py-4">NT</th>
                                    <th class="px-5 py-4">Fecha</th>
                                    <th class="px-5 py-4">Tipo de examen</th>
                                    <th class="px-5 py-4">Glucosa</th>
                                    <th class="px-5 py-4">Colesterol</th>
                                    <th class="px-5 py-4">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse ($evaluations as $evaluation)
                                    <tr class="text-sm text-slate-700">
                                        <td class="px-5 py-4 font-semibold text-slate-900">{{ $evaluation->trabajador?->nombre }} {{ $evaluation->trabajador?->apellido_paterno }} {{ $evaluation->trabajador?->apellido_materno }}</td>
                                        <td class="px-5 py-4">{{ $evaluation->trabajador?->nt ?? '—' }}</td>
                                        <td class="px-5 py-4">{{ $evaluation->fecha_evaluacion?->format('d/m/Y') }}</td>
                                        <td class="px-5 py-4">{{ $evaluation->tipo_examen }}</td>
                                        <td class="px-5 py-4">{{ $evaluation->glucosa }}</td>
                                        <td class="px-5 py-4">{{ $evaluation->colesterol }}</td>
                                        <td class="px-5 py-4">
                                            <div class="flex flex-col items-start gap-2">
                                                @if ($evaluation->trabajador && auth()->user()->can('view', $evaluation->trabajador))
                                                    <a
                                                        href="{{ route('trabajadores.expediente', [
                                                            'trabajador' => $evaluation->trabajador,
                                                            'seccion' => 'evaluaciones-clinicas',
                                                            'origen' => 'laboratorio',
                                                            'evaluacion' => $evaluation->id,
                                                        ]) }}"
                                                        class="font-bold text-red-800 hover:text-red-950"
                                                    >Ver evaluación</a>
                                                    <a
                                                        href="{{ route('trabajadores.expediente', [
                                                            'trabajador' => $evaluation->trabajador,
                                                            'origen' => 'laboratorio',
                                                        ]) }}"
                                                        class="font-bold text-red-800 hover:text-red-950"
                                                    >Abrir expediente</a>
                                                @endif
                                                @if (auth()->user()->can('update', $evaluation))
                                                    <button type="button" wire:click="editEvaluation({{ $evaluation->id }})" class="font-bold text-red-800 hover:text-red-950">Editar</button>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="px-5 py-10 text-center text-sm text-slate-500">No se encontraron evaluaciones clínicas.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                        <div class="border-t border-slate-100 px-5 py-4">{{ $evaluations->links() }}</div>
                    </div>
                @endif
            </main>
        </section>
    </div>
</div>
