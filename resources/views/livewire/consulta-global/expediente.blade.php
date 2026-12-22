<div class="min-h-screen bg-slate-50 px-4 py-8 sm:px-6 lg:px-8">
    <div class="mx-auto max-w-7xl">
        <nav class="mb-5">
            <a href="{{ route('consulta-global.inicio', ['seccion' => 'trabajadores']) }}" class="text-sm font-bold text-red-900 hover:text-red-700">
                &larr; Regresar a Consulta Global
            </a>
        </nav>

        <header class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-xl shadow-slate-900/5">
            <div class="bg-gradient-to-r from-red-950 via-red-900 to-red-800 px-6 py-7 text-white sm:px-8">
                <div class="flex flex-col gap-6 sm:flex-row sm:items-center">
                    <div class="relative h-28 w-28 shrink-0">
                        @if ($photoUrl)
                            <img src="{{ $photoUrl }}" alt="Fotografía del trabajador" class="h-full w-full rounded-2xl border-2 border-white/30 object-cover shadow-lg">
                        @else
                            <div class="flex h-full w-full items-center justify-center rounded-2xl border border-white/25 bg-white/10 text-sm font-semibold">Sin fotografía</div>
                        @endif
                    </div>
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.2em] text-red-100">Capital Humano · Expediente global</p>
                        <h1 class="mt-2 text-2xl font-black sm:text-3xl">{{ trim($trabajador->nombre.' '.$trabajador->apellido_paterno.' '.$trabajador->apellido_materno) }}</h1>
                        <p class="mt-2 text-sm text-red-100">
                            NT: {{ $trabajador->nt }}
                            @if ($canViewPersonalData)
                                <span class="mx-2 text-white/40">·</span> CURP: {{ $trabajador->curp ?: '—' }}
                            @endif
                        </p>
                    </div>
                </div>
            </div>

            @if ($currentHistory)
                <div class="grid gap-3 p-5 sm:grid-cols-2 lg:grid-cols-5">
                    @foreach ([
                        'Puesto actual' => $currentHistory->puesto?->nombre,
                        'Departamento actual' => $currentHistory->departamento?->nombre,
                        'Gerencia organizacional actual' => $currentHistory->gerenciaTrabajador?->nombre,
                        'Obra actual' => $currentHistory->obra?->nombre,
                        'Estado laboral' => $currentHistory->estado_vigencia,
                    ] as $label => $value)
                        <div class="rounded-2xl border border-slate-100 bg-slate-50 p-4">
                            <p class="text-xs font-black uppercase tracking-wider text-slate-400">{{ $label }}</p>
                            <p class="mt-2 text-sm font-bold text-slate-900">{{ $value ?: '—' }}</p>
                        </div>
                    @endforeach
                </div>
            @endif
        </header>

        <div class="mt-6 grid gap-6 lg:grid-cols-[240px_minmax(0,1fr)]">
            <aside class="h-fit rounded-3xl border border-slate-200 bg-white p-3 shadow-sm lg:sticky lg:top-5">
                <nav class="space-y-1">
                    @foreach ($sections as $key => $sectionDefinition)
                        <button type="button" wire:click="selectSection('{{ $key }}')" @class([
                            'w-full rounded-xl px-3 py-2.5 text-left text-sm font-bold transition',
                            'bg-red-950 text-white' => $activeSection['label'] === $sectionDefinition['label'],
                            'text-slate-600 hover:bg-rose-50 hover:text-red-900' => $activeSection['label'] !== $sectionDefinition['label'],
                        ])>{{ $sectionDefinition['label'] }}</button>
                    @endforeach
                </nav>
            </aside>

            <main class="min-w-0 rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                <p class="text-xs font-black uppercase tracking-[0.18em] text-red-800">Expediente · {{ $trabajador->nt }}</p>
                <h2 class="mt-1 text-2xl font-black text-slate-950">{{ $activeSection['label'] }}</h2>

                @if ($section === 'historial-laboral')
                    @if ($currentHistory)
                        <div class="mt-5">
                            <h3 class="text-sm font-black uppercase tracking-wide text-slate-700">Situación laboral actual</h3>
                            <dl class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                                @foreach ([
                                    'Gerencia' => $currentHistory->gerenciaTrabajador?->nombre,
                                    'Departamento' => $currentHistory->departamento?->nombre,
                                    'Puesto' => $currentHistory->puesto?->nombre,
                                    'Obra' => $currentHistory->obra?->nombre,
                                    'Fecha de inicio' => $currentHistory->fecha_inicio?->format('d/m/Y'),
                                    'Fecha de fin' => $currentHistory->fecha_fin?->format('d/m/Y'),
                                    'Estado' => $currentHistory->estado_vigencia,
                                    'Salario base' => $canViewSalary ? $currentHistory->salario_base : null,
                                    'Salario diario' => $canViewSalary ? $currentHistory->salario_diario : null,
                                    'Registro patronal' => $currentHistory->registro_patronal,
                                    'Correo laboral' => $currentHistory->correo_laboral,
                                ] as $label => $value)
                                    @if ($value !== null)
                                        <div class="rounded-2xl border border-slate-100 bg-slate-50 p-4">
                                            <dt class="text-xs font-black uppercase tracking-wider text-slate-400">{{ $label }}</dt>
                                            <dd class="mt-1.5 text-sm font-semibold text-slate-900">{{ $value }}</dd>
                                        </div>
                                    @endif
                                @endforeach
                            </dl>
                        </div>
                    @endif
                    <h3 class="mt-7 text-sm font-black uppercase tracking-wide text-slate-700">Historial de movimientos</h3>
                @endif

                @if ($details)
                    <dl class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($details as $label => $value)
                            <div class="rounded-2xl border border-slate-100 bg-slate-50 p-4">
                                <dt class="text-xs font-black uppercase tracking-wider text-slate-400">{{ $label }}</dt>
                                <dd class="mt-1.5 break-words text-sm font-semibold text-slate-900">{{ $value instanceof \DateTimeInterface ? $value->format('d/m/Y') : ($value === null || $value === '' ? '—' : (is_bool($value) ? ($value ? 'Sí' : 'No') : $value)) }}</dd>
                            </div>
                        @endforeach
                    </dl>
                @endif

                @if ($records && in_array($section, ['historial-laboral', 'vacaciones', 'incapacidades', 'contratos', 'movimientos-afiliatorios', 'cursos', 'sanciones', 'contactos-emergencia', 'escolaridad', 'dependientes-familiares', 'evaluaciones-clinicas', 'evaluaciones-psicologicas', 'equipo-asignado', 'epp-asignado'], true))
                    @if ($section === 'movimientos-afiliatorios')
                        @if ($records->isEmpty())
                            <p class="mt-5 rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-5 py-10 text-center text-sm font-semibold text-slate-500">
                                No hay movimientos afiliatorios registrados
                            </p>
                        @else
                            <div class="mt-5 space-y-4">
                                @foreach ($records as $record)
                                    @include('components.affiliation-movement-card', [
                                        'movement' => $record,
                                        'worker' => $trabajador,
                                        'wireKey' => 'global-movement-'.$record->id,
                                    ])
                                @endforeach
                            </div>
                        @endif
                    @else
                        <div class="mt-5 space-y-3">
                            @foreach ($records as $record)
                                <article class="rounded-2xl border border-slate-100 bg-slate-50 p-4">
                                    <dl class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                                        @foreach ($recordColumns as $label => $field)
                                            <div>
                                                <dt class="text-xs font-black uppercase tracking-wider text-slate-400">{{ $label }}</dt>
                                                <dd class="mt-1.5 text-sm font-semibold text-slate-900">
                                                    @if ($section === 'cursos' && $field === 'constancia_path')
                                                        @if (filled($record->constancia_path) && auth()->user()->can('view', $record))
                                                            <a href="{{ route('cursos.constancia', $record) }}" target="_blank" rel="noopener" class="font-bold text-red-900 underline hover:text-red-700">Ver constancia</a>
                                                        @else
                                                            —
                                                        @endif
                                                    @elseif ($section === 'sanciones' && $field === 'adjunto')
                                                        @if (filled($record->adjunto) && auth()->user()->can('view', $record))
                                                            <a href="{{ route('sanciones.adjunto', $record) }}" target="_blank" rel="noopener" class="font-bold text-red-900 underline hover:text-red-700">Ver documento</a>
                                                        @else
                                                            —
                                                        @endif
                                                    @elseif ($section === 'contratos' && $field === 'documento_path')
                                                        @if (filled($record->documento_path) && auth()->user()->can('view', $record))
                                                            <a href="{{ route('contratos.documento', $record) }}" target="_blank" rel="noopener" class="font-bold text-red-900 underline hover:text-red-700">Ver contrato</a>
                                                        @else
                                                            —
                                                        @endif
                                                    @else
                                                        {{ $this->formatValue(data_get($record, $field)) }}
                                                    @endif
                                                </dd>
                                            </div>
                                        @endforeach
                                    </dl>
                                </article>
                            @endforeach
                        </div>
                    @endif
                    @if (method_exists($records, 'links'))
                        <div class="mt-5">{{ $records->links() }}</div>
                    @endif
                @endif

                @if ($section === 'evaluaciones-clinicas')
                    @if ($clinicalEvaluation)
                        <div class="mt-5 space-y-4">
                            @foreach ($clinicalEvaluationGroups as $groupLabel => $fields)
                                <section class="rounded-2xl border border-slate-100 p-4">
                                    <h3 class="text-sm font-black text-slate-800">{{ $groupLabel }}</h3>
                                    <dl class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                                        @foreach ($fields as $label => $value)
                                            <div class="rounded-xl bg-slate-50 p-3">
                                                <dt class="text-xs font-black uppercase tracking-wider text-slate-400">{{ $label }}</dt>
                                                <dd class="mt-1 text-sm font-semibold text-slate-900">{{ $this->formatValue($value) }}</dd>
                                            </div>
                                        @endforeach
                                    </dl>
                                </section>
                            @endforeach
                            <button type="button" wire:click="closeClinicalEvaluation" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-bold text-slate-700">Cerrar evaluación</button>
                        </div>
                    @else
                        <div class="mt-5 space-y-3">
                            @foreach ($records as $evaluation)
                                <button type="button" wire:click="openClinicalEvaluation({{ $evaluation->id }})" class="w-full rounded-2xl border border-slate-100 bg-slate-50 p-4 text-left">
                                    <span class="font-bold text-slate-900">Ver evaluación</span>
                                    <span class="ml-2 text-sm text-slate-500">{{ $evaluation->fecha_evaluacion?->format('d/m/Y') ?? 'Fecha no registrada' }}</span>
                                </button>
                            @endforeach
                        </div>
                    @endif
                @endif

                @if ($section === 'evaluaciones-psicologicas')
                    @if ($psychologicalEvaluation)
                        <div class="mt-5 space-y-4">
                            @foreach ($psychologicalEvaluationGroups as $groupLabel => $fields)
                                <section class="rounded-2xl border border-slate-100 p-4">
                                    <h3 class="text-sm font-black text-slate-800">{{ $groupLabel }}</h3>
                                    <dl class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                                        @foreach ($fields as $label => $value)
                                            <div class="rounded-xl bg-slate-50 p-3">
                                                <dt class="text-xs font-black uppercase tracking-wider text-slate-400">{{ $label }}</dt>
                                                <dd class="mt-1 text-sm font-semibold text-slate-900">{{ $this->formatValue($value) }}</dd>
                                            </div>
                                        @endforeach
                                    </dl>
                                </section>
                            @endforeach
                            <button type="button" wire:click="closePsychologicalEvaluation" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-bold text-slate-700">Cerrar evaluación</button>
                        </div>
                    @else
                        <div class="mt-5 space-y-3">
                            @foreach ($records as $evaluation)
                                <button type="button" wire:click="openPsychologicalEvaluation({{ $evaluation->id }})" class="w-full rounded-2xl border border-slate-100 bg-slate-50 p-4 text-left">
                                    <span class="font-bold text-slate-900">Ver evaluación</span>
                                    <span class="ml-2 text-sm text-slate-500">{{ $evaluation->fecha_eval?->format('d/m/Y') ?? 'Fecha no registrada' }}</span>
                                </button>
                            @endforeach
                        </div>
                    @endif
                @endif
            </main>
        </div>
    </div>
</div>
