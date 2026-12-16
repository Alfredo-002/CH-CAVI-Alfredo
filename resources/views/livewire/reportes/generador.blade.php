<section class="space-y-6">
    <div>
        @if (auth()->user()?->gerencia?->nombre === \App\Models\Gerencia::CONSULTA_GLOBAL
            && auth()->user()?->tipoUsuario?->nombre === \App\Models\User::TIPO_CONSULTA)
            <a
                href="{{ route('consulta-global.inicio') }}"
                class="mb-4 inline-flex items-center gap-2 text-sm font-bold text-red-950 transition hover:text-red-700"
            >
                <span aria-hidden="true">&larr;</span>
                Regresar a Consulta Global
            </a>
        @endif
        <p class="text-xs font-bold uppercase tracking-[0.2em] text-red-800">
            {{ $definition['gerencia'] }}
        </p>
        <h1 class="mt-1 text-3xl font-black text-slate-950">Reportes</h1>
        <p class="mt-2 text-sm text-slate-600">
            Genera reportes PDF con la información que tu gerencia está autorizada a consultar.
        </p>
    </div>

    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
            <div class="{{ $definition['date_column'] !== null || $definition['catalog_filter'] !== null ? 'md:col-span-2' : '' }}">
                <label for="report-type" class="text-sm font-semibold text-slate-700">
                    Tipo de reporte
                </label>
                <select
                    id="report-type"
                    wire:model.live="reportKey"
                    class="mt-2 w-full rounded-xl border-slate-200 px-4 py-3 text-sm"
                >
                    @foreach ($reportOptions as $key => $title)
                        <option value="{{ $key }}">{{ $title }}</option>
                    @endforeach
                </select>
            </div>

            @if ($definition['date_column'] !== null)
                <div>
                    <label for="report-date-from" class="text-sm font-semibold text-slate-700">
                        Fecha inicial{{ $definition['date_required'] ? ' *' : ' (opcional)' }}
                    </label>
                    <input
                        id="report-date-from"
                        type="date"
                        wire:model.live="dateFrom"
                        class="mt-2 w-full rounded-xl border-slate-200 px-4 py-3 text-sm"
                    >
                </div>
                <div>
                    <label for="report-date-to" class="text-sm font-semibold text-slate-700">
                        Fecha final{{ $definition['date_required'] ? ' *' : ' (opcional)' }}
                    </label>
                    <input
                        id="report-date-to"
                        type="date"
                        wire:model.live="dateTo"
                        class="mt-2 w-full rounded-xl border-slate-200 px-4 py-3 text-sm"
                    >
                </div>
            @endif

            @if ($definition['catalog_filter'] !== null)
                <div>
                    <label for="report-catalog-filter" class="text-sm font-semibold text-slate-700">
                        {{ ucfirst($definition['catalog_filter']) }}
                    </label>
                    <select
                        id="report-catalog-filter"
                        wire:model.live="filterId"
                        class="mt-2 w-full rounded-xl border-slate-200 px-4 py-3 text-sm"
                    >
                        <option value="">Todas</option>
                        @foreach ($filterOptions as $option)
                            <option value="{{ $option->id }}">{{ $option->nombre }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
        </div>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col gap-4 border-b border-slate-100 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <div>
                <h2 class="text-lg font-black text-slate-950">{{ $definition['title'] }}</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Vista previa · {{ number_format(count($preview['rows'])) }} registros
                </p>
            </div>

            <button
                type="button"
                wire:click="downloadPdf"
                wire:loading.attr="disabled"
                wire:target="downloadPdf"
                @disabled($preview['error'] !== null)
                class="inline-flex items-center justify-center rounded-xl bg-red-900 px-5 py-3 text-sm font-bold text-white shadow-md hover:bg-red-950 disabled:cursor-not-allowed disabled:opacity-50"
            >
                <span wire:loading.remove wire:target="downloadPdf">Descargar PDF</span>
                <span wire:loading wire:target="downloadPdf">Generando PDF…</span>
            </button>
        </div>

        @if ($preview['error'] !== null)
            <p role="alert" class="border-b border-red-100 bg-red-50 px-5 py-3 text-sm font-medium text-red-800 sm:px-6">
                {{ $preview['error'] }}
            </p>
        @endif

        <div class="space-y-4 px-5 py-4 sm:px-6">
            @if ($preview['filters'] !== [])
                <dl class="flex flex-wrap gap-x-6 gap-y-2 text-xs text-slate-600">
                    @foreach ($preview['filters'] as $label => $value)
                        <div class="flex gap-1">
                            <dt class="font-bold text-slate-700">{{ $label }}:</dt>
                            <dd>{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            @else
                <p class="text-xs text-slate-500">Sin filtros adicionales.</p>
            @endif

            <div class="overflow-x-auto rounded-xl border border-slate-200">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-red-900 text-xs font-bold uppercase tracking-wide text-white">
                        <tr>
                            @foreach ($preview['columns'] as $column)
                                <th scope="col" class="whitespace-nowrap px-4 py-3">{{ $column }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($preview['rows'] as $row)
                            <tr class="even:bg-slate-50">
                                @foreach ($row as $value)
                                    <td class="whitespace-nowrap px-4 py-3 text-slate-700">
                                        {{ is_scalar($value) ? $value : '' }}
                                    </td>
                                @endforeach
                            </tr>
                        @empty
                            <tr>
                                <td
                                    colspan="{{ count($preview['columns']) }}"
                                    class="px-4 py-8 text-center text-sm text-slate-500"
                                >
                                    {{ $preview['error'] ? 'Corrige los filtros para consultar el reporte.' : 'No hay registros para los filtros seleccionados.' }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</section>
