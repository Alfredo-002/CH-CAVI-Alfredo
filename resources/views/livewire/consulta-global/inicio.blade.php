<div class="min-h-screen bg-slate-50">
    <div class="mx-auto max-w-[1600px] px-4 py-6 sm:px-6 lg:px-8">
        <div class="mb-6 overflow-hidden rounded-3xl bg-gradient-to-r from-red-950 via-red-900 to-rose-800 p-6 text-white shadow-xl sm:p-8">
            <div class="flex flex-col justify-between gap-5 md:flex-row md:items-center">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.24em] text-rose-200">Grupo CAVI · Capital Humano</p>
                    <h1 class="mt-2 text-3xl font-black tracking-tight">Consulta Global</h1>
                    <p class="mt-2 max-w-2xl text-sm text-rose-100">Consulta de información autorizada de los módulos de CH</p>
                </div>
                <div class="rounded-2xl border border-white/20 bg-white/10 px-4 py-3 text-sm backdrop-blur">
                    <p class="font-bold">{{ auth()->user()->name }}</p>
                    <p class="mt-1 text-rose-100">Bienvenido a Consultas</p>
                </div>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-[250px_minmax(0,1fr)]">
            <aside class="h-fit rounded-2xl border border-slate-200 bg-white p-3 shadow-sm lg:sticky lg:top-5">
                <p class="px-3 py-2 text-xs font-black uppercase tracking-wider text-slate-400">Navegación</p>
                <nav class="grid grid-cols-2 gap-1 sm:grid-cols-3 lg:grid-cols-1">
                    @foreach ($sections as $key => $label)
                        <button
                            type="button"
                            wire:click="openSection('{{ $key }}')"
                            @class([
                                'rounded-xl px-3 py-2.5 text-left text-sm font-bold transition',
                                'bg-red-950 text-white shadow-sm' => $section === $key,
                                'text-slate-600 hover:bg-rose-50 hover:text-red-900' => $section !== $key,
                            ])
                        >
                            {{ $label }}
                        </button>
                    @endforeach
                    <a
                        href="{{ route('consulta-global.reportes') }}"
                        class="rounded-xl px-3 py-2.5 text-left text-sm font-bold text-slate-600 transition hover:bg-rose-50 hover:text-red-900"
                    >Reportes</a>
                </nav>
                <div class="mt-4 border-t border-slate-100 px-3 pt-4">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="text-sm font-bold text-slate-500 hover:text-red-900">Cerrar sesión</button>
                    </form>
                </div>
            </aside>

            <main class="min-w-0">
                @if (session()->has('status'))
                    <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">
                        {{ session('status') }}
                    </div>
                @endif

                @if ($section === 'inicio')
                    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                        <div class="mb-6">
                            <p class="text-xs font-black uppercase tracking-wider text-red-800">Resumen institucional</p>
                            <h2 class="mt-1 text-2xl font-black text-slate-950">Vista general</h2>
                            <p class="mt-2 text-sm text-slate-500">Indicadores consultados desde los registros actuales de PIIC.</p>
                        </div>
                        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                            @foreach ($dashboard as $label => $value)
                                <article class="rounded-2xl border border-slate-100 bg-slate-50 p-5">
                                    <p class="text-sm font-semibold text-slate-500">{{ $label }}</p>
                                    <p class="mt-3 text-3xl font-black text-red-950">{{ $value === null ? 'No autorizado' : number_format($value) }}</p>
                                </article>
                            @endforeach
                        </div>
                        <div class="mt-7">
                            <h3 class="text-sm font-black uppercase tracking-wide text-slate-700">Accesos rápidos</h3>
                            <div class="mt-3 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                                @foreach (['trabajadores', 'equipos', 'seguridad-epp'] as $quickSection)
                                    <button
                                        type="button"
                                        wire:click="openSection('{{ $quickSection }}')"
                                        class="rounded-xl border border-slate-200 px-4 py-3 text-left text-sm font-bold text-slate-700 hover:border-red-200 hover:bg-rose-50 hover:text-red-900"
                                    >{{ $sections[$quickSection] }}</button>
                                @endforeach
                                <a href="{{ route('consulta-global.reportes') }}" class="rounded-xl border border-slate-200 px-4 py-3 text-sm font-bold text-slate-700 hover:border-red-200 hover:bg-rose-50 hover:text-red-900">Reportes PDF</a>
                            </div>
                        </div>
                    </section>
                @elseif ($section === 'trabajadores')
                    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                            <div>
                                <p class="text-xs font-black uppercase tracking-wider text-red-800">Directorio global</p>
                                <h2 class="mt-1 text-2xl font-black text-slate-950">Trabajadores</h2>
                            </div>
                            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Buscar por NT, nombre o CURP" class="w-full rounded-xl border-slate-200 bg-slate-50 px-4 py-3 text-sm sm:max-w-sm">
                        </div>
                        <div class="mt-5 flex flex-wrap gap-2" role="tablist" aria-label="Estado laboral">
                            <button type="button" role="tab" aria-selected="{{ $workerStatusTab === 'activos' ? 'true' : 'false' }}" wire:click="setWorkerStatusTab('activos')" @class(['rounded-xl px-4 py-2.5 text-sm font-bold transition', 'bg-red-950 text-white shadow-sm' => $workerStatusTab === 'activos', 'bg-slate-100 text-slate-600 hover:bg-rose-50 hover:text-red-900' => $workerStatusTab !== 'activos'])>Activos</button>
                            <button type="button" role="tab" aria-selected="{{ $workerStatusTab === 'inactivos' ? 'true' : 'false' }}" wire:click="setWorkerStatusTab('inactivos')" @class(['rounded-xl px-4 py-2.5 text-sm font-bold transition', 'bg-red-950 text-white shadow-sm' => $workerStatusTab === 'inactivos', 'bg-slate-100 text-slate-600 hover:bg-rose-50 hover:text-red-900' => $workerStatusTab !== 'inactivos'])>Inactivos / Bajas</button>
                        </div>
                        <div class="mt-5 overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-100 text-left text-sm">
                                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                                    <tr>
                                        <th class="px-3 py-3">NT</th><th class="px-3 py-3">Nombre completo</th><th class="px-3 py-3">Empresa</th><th class="px-3 py-3">Gerencia organizacional</th><th class="px-3 py-3">Departamento</th><th class="px-3 py-3">Puesto</th><th class="px-3 py-3">Obra</th><th class="px-3 py-3">Estado laboral</th><th class="px-3 py-3">Disponibilidad</th><th class="px-3 py-3">Expediente</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @forelse ($workers as $worker)
                                        @php($history = $worker->historialLaboral->first())
                                        <tr>
                                            <td class="whitespace-nowrap px-3 py-3 font-bold text-slate-800">{{ $worker->nt }}</td>
                                            <td class="whitespace-nowrap px-3 py-3">{{ trim($worker->nombre.' '.$worker->apellido_paterno.' '.$worker->apellido_materno) }}</td>
                                            <td class="px-3 py-3">{{ $worker->empresa?->razon_social ?? 'No registrada' }}</td>
                                            <td class="px-3 py-3">{{ $history?->gerenciaTrabajador?->nombre ?? '—' }}</td>
                                            <td class="px-3 py-3">{{ $history?->departamento?->nombre ?? '—' }}</td>
                                            <td class="px-3 py-3">{{ $history?->puesto?->nombre ?? '—' }}</td>
                                            <td class="px-3 py-3">{{ $history?->obra?->nombre ?? '—' }}</td>
                                            <td class="px-3 py-3">{{ $history?->estado_vigencia ?? 'Sin relación laboral vigente' }}</td>
                                            <td class="px-3 py-3">{{ $worker->disponibilidadLaboral() }}</td>
                                            <td class="whitespace-nowrap px-3 py-3">
                                                <a class="font-bold text-red-900 underline decoration-red-200 underline-offset-2" href="{{ route('consulta-global.trabajadores.expediente', $worker) }}">Ver expediente</a>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="10" class="px-3 py-8 text-center text-slate-500">{{ $workerStatusTab === 'activos' ? 'No hay trabajadores laboralmente activos.' : 'No hay trabajadores inactivos o dados de baja.' }}</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-5">{{ $workers->links() }}</div>
                    </section>
                @elseif ($section === 'equipos')
                    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                            <div><p class="text-xs font-black uppercase tracking-wider text-red-800">Inventario consultivo</p><h2 class="mt-1 text-2xl font-black text-slate-950">Equipos electrónicos</h2></div>
                            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Tipo, marca, modelo, serie u obra" class="w-full rounded-xl border-slate-200 bg-slate-50 px-4 py-3 text-sm sm:max-w-sm">
                        </div>
                        <div class="mt-4 grid gap-3 sm:grid-cols-3">
                            <select wire:model.live="equipmentType" class="rounded-xl border-slate-200 bg-slate-50 px-3 py-2.5 text-sm"><option value="">Todos los tipos</option>@foreach ($equipmentTypes as $type)<option value="{{ $type }}">{{ $type }}</option>@endforeach</select>
                            <select wire:model.live="equipmentStatus" class="rounded-xl border-slate-200 bg-slate-50 px-3 py-2.5 text-sm"><option value="">Todos los estados</option>@foreach ($equipmentStatuses as $status)<option value="{{ $status }}">{{ $status }}</option>@endforeach</select>
                            <select wire:model.live="equipmentWork" class="rounded-xl border-slate-200 bg-slate-50 px-3 py-2.5 text-sm"><option value="">Todas las obras</option>@foreach ($equipmentWorks as $work)<option value="{{ $work->id }}">{{ $work->nombre }}</option>@endforeach</select>
                        </div>
                        <div class="mt-5 overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-100 text-left text-sm">
                                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-3 py-3">Fotografía</th><th class="px-3 py-3">Tipo</th><th class="px-3 py-3">Marca / modelo</th><th class="px-3 py-3">Número de serie</th><th class="px-3 py-3">Obra</th><th class="px-3 py-3">Estado</th><th class="px-3 py-3">Asignación actual</th><th class="px-3 py-3">Incidencia patrimonial</th><th class="px-3 py-3">Ficha</th></tr></thead>
                                <tbody class="divide-y divide-slate-100">
                                    @forelse ($equipment as $item)
                                        <tr>
                                            <td class="px-3 py-3">
                                                @if ($equipmentPhotoUrls[$item->id] ?? null)
                                                    <img src="{{ $equipmentPhotoUrls[$item->id] }}" alt="Fotografía de {{ $item->tipo_dispositivo }}" class="h-12 w-12 rounded-lg border border-slate-200 bg-white object-contain p-1">
                                                @else
                                                    <span class="text-xs font-medium text-slate-400">Sin fotografía</span>
                                                @endif
                                            </td>
                                            <td class="px-3 py-3">{{ $item->tipo_dispositivo }}</td><td class="px-3 py-3">{{ $item->marca }} {{ $item->modelo }}</td><td class="px-3 py-3">{{ $item->no_serie }}</td><td class="px-3 py-3">{{ $item->obra?->nombre ?? '—' }}</td><td class="px-3 py-3">{{ $item->act_ina ?: $item->estatus }}</td><td class="px-3 py-3">{{ $item->asignaciones->first()?->trabajador?->nombre ?? 'Sin asignación' }} {{ $item->asignaciones->first()?->trabajador?->apellido_paterno }}</td><td class="px-3 py-3">{{ $item->incidencia_patrimonial_estado }}</td>
                                            <td class="px-3 py-3"><a class="font-bold text-red-900 underline decoration-red-200 underline-offset-2" href="{{ route('consulta-global.equipos.show', $item) }}">Ver expediente</a></td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="9" class="px-3 py-8 text-center text-slate-500">No hay equipos para mostrar.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-5">{{ $equipment->links() }}</div>
                    </section>
                @elseif ($section === 'seguridad-epp')
                    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                        <div><p class="text-xs font-black uppercase tracking-wider text-red-800">Seguridad</p><h2 class="mt-1 text-2xl font-black text-slate-950">Seguridad y EPP</h2></div>
                        <div class="mt-5 flex flex-wrap gap-2">
                            @foreach (['catalogo' => 'Catálogo EPP', 'inventario' => 'Inventario por talla', 'asignaciones' => 'Asignaciones e historial', 'tallas' => 'Tallas registradas'] as $tab => $label)
                                <button type="button" wire:click="openEppTab('{{ $tab }}')" @class(['rounded-xl px-4 py-2 text-sm font-bold', 'bg-red-950 text-white' => $eppTab === $tab, 'bg-slate-100 text-slate-600 hover:bg-rose-50' => $eppTab !== $tab])>{{ $label }}</button>
                            @endforeach
                        </div>
                        <div class="mt-4"><input type="search" wire:model.live.debounce.300ms="search" placeholder="Buscar registros" class="w-full rounded-xl border-slate-200 bg-slate-50 px-4 py-3 text-sm sm:max-w-sm"></div>
                        <div class="mt-5 overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-100 text-left text-sm">
                                @if ($eppTab === 'catalogo')
                                    <thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-3 py-3">EPP</th><th class="px-3 py-3">Talla requerida</th><th class="px-3 py-3">Estado</th><th class="px-3 py-3">Fecha</th></tr></thead>
                                    <tbody class="divide-y divide-slate-100">@forelse ($epp as $item)<tr><td class="px-3 py-3">{{ $item->tipo_epp }}</td><td class="px-3 py-3">{{ $item->talla_requerida ? 'Sí' : 'No' }}</td><td class="px-3 py-3">{{ $item->activo ? 'Activo' : 'Inactivo' }}</td><td class="px-3 py-3">{{ $item->fecha?->format('d/m/Y') ?? '—' }}</td></tr>@empty<tr><td colspan="4" class="px-3 py-8 text-center text-slate-500">Sin registros.</td></tr>@endforelse</tbody>
                                @elseif ($eppTab === 'inventario')
                                    <thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-3 py-3">EPP</th><th class="px-3 py-3">Talla</th><th class="px-3 py-3">Existencias</th></tr></thead>
                                    <tbody class="divide-y divide-slate-100">@forelse ($epp as $item)<tr><td class="px-3 py-3">{{ $item->equipoSeguridad?->tipo_epp }}</td><td class="px-3 py-3">{{ $item->talla }}</td><td class="px-3 py-3">{{ $item->existencia }}</td></tr>@empty<tr><td colspan="3" class="px-3 py-8 text-center text-slate-500">Sin registros.</td></tr>@endforelse</tbody>
                                @elseif ($eppTab === 'asignaciones')
                                    <thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-3 py-3">NT</th><th class="px-3 py-3">Trabajador</th><th class="px-3 py-3">EPP</th><th class="px-3 py-3">Talla</th><th class="px-3 py-3">Fecha de entrega</th></tr></thead>
                                    <tbody class="divide-y divide-slate-100">@forelse ($epp as $item)<tr><td class="px-3 py-3">{{ $item->trabajador?->nt }}</td><td class="px-3 py-3">{{ $item->trabajador?->nombre }} {{ $item->trabajador?->apellido_paterno }}</td><td class="px-3 py-3">{{ $item->equipoSeguridad?->tipo_epp }}</td><td class="px-3 py-3">{{ $item->inventarioEpp?->talla }}</td><td class="px-3 py-3">{{ $item->created_at?->format('d/m/Y') }}</td></tr>@empty<tr><td colspan="5" class="px-3 py-8 text-center text-slate-500">Sin registros.</td></tr>@endforelse</tbody>
                                @else
                                    <thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-3 py-3">NT</th><th class="px-3 py-3">Trabajador</th><th class="px-3 py-3">Tallas registradas</th></tr></thead>
                                    <tbody class="divide-y divide-slate-100">@forelse ($epp as $item)<tr><td class="px-3 py-3">{{ $item->trabajador?->nt }}</td><td class="px-3 py-3">{{ $item->trabajador?->nombre }} {{ $item->trabajador?->apellido_paterno }}</td><td class="px-3 py-3">{{ collect($item->getAttributes())->except(['id', 'trabajador_id', 'created_at', 'updated_at'])->filter()->map(fn ($value, $key) => $key.': '.$value)->implode(' · ') ?: '—' }}</td></tr>@empty<tr><td colspan="3" class="px-3 py-8 text-center text-slate-500">Sin registros.</td></tr>@endforelse</tbody>
                                @endif
                            </table>
                        </div>
                        @if ($epp instanceof \Illuminate\Contracts\Pagination\Paginator)
                            <div class="mt-5">{{ $epp->links() }}</div>
                        @endif
                    </section>
                @elseif ($section === 'registros-gerencia')
                    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                        <p class="text-xs font-black uppercase tracking-wider text-red-800">Consulta por área</p>
                        <h2 class="mt-1 text-2xl font-black text-slate-950">Registros por gerencia</h2>
                        <div class="mt-5 flex flex-wrap gap-2">
                            @foreach ([
                                'reclutamiento' => 'Reclutamiento',
                                'sistemas' => 'Sistemas',
                                'seguridad' => 'Seguridad',
                                'psicologia' => 'Psicología',
                                'laboratorio' => 'Laboratorio',
                                'nominas' => 'Nóminas',
                                'vacaciones' => 'CH/Vacaciones',
                            ] as $tab => $label)
                                <button type="button" wire:click="openManagementRecordTab('{{ $tab }}')" @class([
                                    'rounded-xl px-4 py-2 text-sm font-bold',
                                    'bg-red-950 text-white' => $managementRecordTab === $tab,
                                    'bg-slate-100 text-slate-600 hover:bg-rose-50' => $managementRecordTab !== $tab,
                                ])>{{ $label }}</button>
                            @endforeach
                        </div>

                        <div class="mt-5 overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-100 text-left text-sm">
                                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                                    <tr>
                                        <th class="px-3 py-3">Registro</th>
                                        <th class="px-3 py-3">Detalle</th>
                                        <th class="px-3 py-3">Fecha / estado</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @forelse ($managementRecords as $record)
                                        @if ($managementRecordTab === 'reclutamiento')
                                            @php($history = $record->historialLaboral->first())
                                            <tr><td class="px-3 py-3 font-bold">{{ $record->nt }}</td><td class="px-3 py-3">{{ trim($record->nombre.' '.$record->apellido_paterno.' '.$record->apellido_materno) }} · {{ $history?->puesto?->nombre ?? 'Puesto no registrado' }}</td><td class="px-3 py-3">{{ $history?->estado_vigencia ?? 'Sin relación laboral vigente' }}</td></tr>
                                        @elseif ($managementRecordTab === 'sistemas')
                                            <tr><td class="px-3 py-3 font-bold">{{ $record->no_serie }}</td><td class="px-3 py-3">{{ $record->tipo_dispositivo }} · {{ $record->marca }} {{ $record->modelo }}</td><td class="px-3 py-3">{{ $record->estatus }}</td></tr>
                                        @elseif ($managementRecordTab === 'seguridad')
                                            <tr><td class="px-3 py-3 font-bold">{{ $record->tipo_epp }}</td><td class="px-3 py-3">{{ $record->talla_requerida ? 'Requiere talla' : 'Sin talla requerida' }}</td><td class="px-3 py-3">{{ $record->activo ? 'Activo' : 'Inactivo' }}</td></tr>
                                        @elseif ($managementRecordTab === 'psicologia')
                                            <tr><td class="px-3 py-3 font-bold">{{ $record->trabajador?->nt }}</td><td class="px-3 py-3">{{ trim(($record->trabajador?->nombre ?? '').' '.($record->trabajador?->apellido_paterno ?? '')) }}</td><td class="px-3 py-3">{{ $record->fecha_eval?->format('d/m/Y') ?? '—' }}</td></tr>
                                        @elseif ($managementRecordTab === 'laboratorio')
                                            <tr><td class="px-3 py-3 font-bold">{{ $record->trabajador?->nt }}</td><td class="px-3 py-3">{{ $record->tipo_examen }}</td><td class="px-3 py-3">{{ $record->fecha_evaluacion?->format('d/m/Y') ?? '—' }}</td></tr>
                                        @elseif ($managementRecordTab === 'nominas')
                                            <tr><td class="px-3 py-3 font-bold">{{ $record->trabajador?->nt }}</td><td class="px-3 py-3">{{ $record->puesto?->nombre }} · {{ $record->registro_patronal }}</td><td class="px-3 py-3">{{ $record->fecha_inicio?->format('d/m/Y') ?? '—' }}</td></tr>
                                        @else
                                            <tr><td class="px-3 py-3 font-bold">{{ $record->folio }}</td><td class="px-3 py-3">{{ trim(($record->trabajador?->nombre ?? '').' '.($record->trabajador?->apellido_paterno ?? '')) }} · {{ $record->dias }} días</td><td class="px-3 py-3">{{ $record->fecha_inicio?->format('d/m/Y') ?? '—' }}</td></tr>
                                        @endif
                                    @empty
                                        <tr><td colspan="3" class="px-3 py-8 text-center text-slate-500">Sin registros disponibles.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-5">{{ $managementRecords->links() }}</div>
                    </section>
                @endif
            </main>
        </div>
    </div>
</div>
