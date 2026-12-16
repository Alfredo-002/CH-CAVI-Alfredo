<div class="min-h-screen bg-slate-50 px-4 py-8 sm:px-6 lg:px-8">
    <div class="mx-auto max-w-6xl">
        <nav class="mb-5">
            <a href="{{ route('consulta-global.inicio', ['seccion' => 'equipos']) }}" class="text-sm font-bold text-red-900 hover:text-red-700">
                &larr; Regresar a Consulta Global
            </a>
        </nav>

        <header class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-xl shadow-slate-900/5">
            <div class="bg-gradient-to-r from-red-950 via-red-900 to-red-800 px-6 py-7 text-white sm:px-8">
                <p class="text-xs font-bold uppercase tracking-[0.2em] text-red-100">Capital Humano · Expediente de equipo</p>
                <h1 class="mt-2 text-2xl font-black sm:text-3xl">{{ $equipo->tipo_dispositivo }}</h1>
                <p class="mt-2 text-sm text-red-100">{{ $equipo->marca }} {{ $equipo->modelo }}</p>
            </div>

            <div class="grid gap-6 p-6 md:grid-cols-[220px_minmax(0,1fr)] sm:p-8">
                <div>
                    @if ($photoUrl)
                        <img src="{{ $photoUrl }}" alt="Fotografía del equipo" class="h-52 w-full rounded-2xl border border-slate-200 bg-slate-50 object-contain p-3">
                    @else
                        <div class="flex h-52 items-center justify-center rounded-2xl border border-slate-200 bg-slate-50 text-sm font-bold text-slate-400">Sin fotografía</div>
                    @endif
                </div>

                <dl class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ([
                        'Tipo' => $equipo->tipo_dispositivo,
                        'Marca' => $equipo->marca,
                        'Modelo' => $equipo->modelo,
                        'Número de serie' => $equipo->no_serie,
                        'Obra' => $equipo->obra?->nombre,
                        'Estado' => $equipo->act_ina ?: $equipo->estatus,
                        'Estado operativo' => $equipo->estatus,
                        'Procesador' => $equipo->procesador,
                        'Memoria RAM' => $equipo->ram,
                        'Disco' => $equipo->hd,
                        'Sistema operativo' => $equipo->os,
                        'Color' => $equipo->color,
                        'Funcionalidad' => $equipo->funcionalidad,
                    ] as $label => $value)
                        <div class="rounded-2xl border border-slate-100 bg-slate-50 p-4">
                            <dt class="text-xs font-black uppercase tracking-wider text-slate-400">{{ $label }}</dt>
                            <dd class="mt-1.5 text-sm font-semibold text-slate-900">{{ filled($value) ? $value : '—' }}</dd>
                        </div>
                    @endforeach
                    @if ($canViewCosts)
                        <div class="rounded-2xl border border-slate-100 bg-slate-50 p-4">
                            <dt class="text-xs font-black uppercase tracking-wider text-slate-400">Costo</dt>
                            <dd class="mt-1.5 text-sm font-semibold text-slate-900">{{ $equipo->costos ?? '—' }}</dd>
                        </div>
                    @endif
                </dl>
            </div>
        </header>

        <section class="mt-6 grid gap-6 lg:grid-cols-2">
            <article class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-xl font-black text-slate-950">Historial de asignaciones</h2>
                <div class="mt-4 space-y-3">
                    @forelse ($equipo->asignaciones as $assignment)
                        <div class="rounded-2xl border border-slate-100 bg-slate-50 p-4">
                            <p class="font-bold text-slate-900">{{ trim(($assignment->trabajador?->nombre ?? '').' '.($assignment->trabajador?->apellido_paterno ?? '').' '.($assignment->trabajador?->apellido_materno ?? '')) ?: 'Trabajador no registrado' }}</p>
                            <p class="mt-1 text-sm text-slate-500">Asignación: {{ $assignment->fecha_alta?->format('d/m/Y') ?? '—' }} · Devolución: {{ $assignment->fecha_baja?->format('d/m/Y') ?? 'Sin devolución' }}</p>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">Sin asignaciones registradas.</p>
                    @endforelse
                </div>
            </article>

            <article class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-xl font-black text-slate-950">Fallas pendientes</h2>
                <div class="mt-4 space-y-3">
                    @forelse ($pendingFailures as $failure)
                        <div class="rounded-2xl border border-amber-100 bg-amber-50 p-4">
                            <p class="text-sm font-bold text-slate-900">{{ $failure->fecha?->format('d/m/Y') ?? 'Fecha no registrada' }}</p>
                            <p class="mt-1 text-sm text-slate-600">{{ $failure->descripcion ?? $failure->fallas ?? 'Sin descripción' }}</p>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">No hay fallas pendientes.</p>
                    @endforelse
                </div>
            </article>

            <article class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm lg:col-span-2">
                <h2 class="text-xl font-black text-slate-950">Historial de fallas e incidencias</h2>
                <div class="mt-4 grid gap-3 md:grid-cols-2">
                    @foreach ($equipo->fallas as $failure)
                        <div class="rounded-2xl border border-slate-100 bg-slate-50 p-4">
                            <p class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ $failure->fecha?->format('d/m/Y') ?? 'Fecha no registrada' }}</p>
                            <p class="mt-2 text-sm font-semibold text-slate-900">{{ $failure->descripcion ?? $failure->fallas ?? 'Sin descripción' }}</p>
                            <p class="mt-1 text-sm text-slate-500">{{ $failure->solucion ?? $failure->solucion_aplicada ?? 'Sin solución registrada' }}</p>
                        </div>
                    @endforeach
                    @foreach ($equipo->incidenciasPatrimoniales as $incident)
                        <div class="rounded-2xl border border-rose-100 bg-rose-50 p-4">
                            <p class="text-xs font-black uppercase tracking-wider text-red-800">Robo / extravío</p>
                            <p class="mt-2 text-sm font-semibold text-slate-900">{{ $incident->fecha?->format('d/m/Y') ?? 'Fecha no registrada' }}</p>
                            <p class="mt-1 text-sm text-slate-600">{{ $incident->incidencia ?? $incident->descripcion ?? 'Sin detalle registrado' }}</p>
                        </div>
                    @endforeach
                </div>
            </article>
        </section>
    </div>
</div>
