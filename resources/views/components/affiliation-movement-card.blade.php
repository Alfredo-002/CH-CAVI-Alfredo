<article wire:key="{{ $wireKey }}" class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
    <dl class="grid gap-3 sm:grid-cols-2 lg:grid-cols-2">
        <div>
            <dt class="text-xs font-black uppercase tracking-wider text-slate-400">Fecha del movimiento</dt>
            <dd class="mt-1.5 text-sm font-semibold text-slate-900">{{ $movement->fecha_movimiento?->format('d/m/Y') ?? '—' }}</dd>
        </div>
        <div>
            <dt class="text-xs font-black uppercase tracking-wider text-slate-400">Tipo de movimiento</dt>
            <dd class="mt-1.5">
                @if ($movement->tipo === 'Alta')
                    <span class="inline-flex rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold text-emerald-800">{{ $movement->tipo }}</span>
                @elseif ($movement->tipo === 'Baja')
                    <span class="inline-flex rounded-full bg-rose-100 px-3 py-1 text-xs font-bold text-rose-800">{{ $movement->tipo }}</span>
                @else
                    <span class="inline-flex rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-700">{{ $movement->tipo }}</span>
                @endif
            </dd>
        </div>
        <div>
            <dt class="text-xs font-black uppercase tracking-wider text-slate-400">NT del trabajador</dt>
            <dd class="mt-1.5 text-sm font-semibold text-slate-900">{{ $worker?->nt ?? '—' }}</dd>
        </div>
        <div>
            <dt class="text-xs font-black uppercase tracking-wider text-slate-400">Nombre completo</dt>
            <dd class="mt-1.5 text-sm font-semibold text-slate-900">
                {{ trim(implode(' ', array_filter([$worker?->nombre, $worker?->apellido_paterno, $worker?->apellido_materno]))) ?: '—' }}
            </dd>
        </div>
        <div>
            <dt class="text-xs font-black uppercase tracking-wider text-slate-400">Empresa</dt>
            <dd class="mt-1.5 text-sm font-semibold text-slate-900">{{ $movement->empresa?->razon_social ?? '—' }}</dd>
        </div>
        <div>
            <dt class="text-xs font-black uppercase tracking-wider text-slate-400">Registro patronal</dt>
            <dd class="mt-1.5 text-sm font-semibold text-slate-900">{{ $movement->registro_patronal ?: '—' }}</dd>
        </div>
    </dl>
</article>
