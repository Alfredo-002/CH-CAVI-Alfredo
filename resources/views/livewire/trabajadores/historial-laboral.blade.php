<div>
    <div class="mb-8">
        <a href="{{ route('trabajadores.index') }}" class="text-sm font-medium text-blue-700 hover:text-blue-900">
            &larr; Regresar a trabajadores
        </a>
        <h1 class="mt-3 text-2xl font-semibold">Historial laboral</h1>
        <p class="mt-1 text-sm text-slate-600">
            {{ $trabajador->nt }} — {{ $trabajador->nombre }} {{ $trabajador->apellido_paterno }} {{ $trabajador->apellido_materno }}
        </p>
    </div>

    @if (session('status'))
        <div role="status" class="mb-6 rounded-md bg-green-50 p-3 text-sm text-green-800">{{ session('status') }}</div>
    @endif

    @if ($puedeCrear)
        <section class="mb-8 rounded-xl bg-white p-6 shadow-sm">
            <h2 class="text-lg font-semibold">{{ $editingId ? 'Editar asignación laboral' : 'Registrar asignación laboral' }}</h2>
            <form wire:submit="save" class="mt-5 space-y-6">
                <fieldset class="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <label for="gerencia_trabajador_id" class="block text-sm font-medium">Gerencia organizacional *</label>
                        <select id="gerencia_trabajador_id" wire:model="form.gerencia_trabajador_id" required class="form-input">
                            <option value="">Selecciona...</option>
                            @foreach ($gerenciaTrabajadores as $gerenciaTrabajador)
                                <option value="{{ $gerenciaTrabajador->id }}">{{ $gerenciaTrabajador->nombre }}</option>
                            @endforeach
                        </select>
                        @error('form.gerencia_trabajador_id') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="departamento_id" class="block text-sm font-medium">Departamento *</label>
                        <select id="departamento_id" wire:model="form.departamento_id" required class="form-input">
                            <option value="">Selecciona...</option>
                            @foreach ($departamentos as $departamento)
                                <option value="{{ $departamento->id }}">{{ $departamento->nombre }}</option>
                            @endforeach
                        </select>
                        @error('form.departamento_id') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="obra_id" class="block text-sm font-medium">Obra *</label>
                        <select id="obra_id" wire:model="form.obra_id" required class="form-input">
                            <option value="">Selecciona...</option>
                            @foreach ($obras as $obra)
                                <option value="{{ $obra->id }}">{{ $obra->nombre }}</option>
                            @endforeach
                        </select>
                        @error('form.obra_id') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="puesto_id" class="block text-sm font-medium">Puesto *</label>
                        <select id="puesto_id" wire:model="form.puesto_id" required class="form-input">
                            <option value="">Selecciona...</option>
                            @foreach ($puestos as $puesto)
                                <option value="{{ $puesto->id }}">{{ $puesto->nombre }}</option>
                            @endforeach
                        </select>
                        @error('form.puesto_id') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="fecha_inicio" class="block text-sm font-medium">Fecha de inicio *</label>
                        <input id="fecha_inicio" type="date" wire:model="form.fecha_inicio" required class="form-input">
                        @error('form.fecha_inicio') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="fecha_fin" class="block text-sm font-medium">Fecha de fin</label>
                        <input id="fecha_fin" type="date" wire:model="form.fecha_fin" class="form-input">
                        @error('form.fecha_fin') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="salario_base" class="block text-sm font-medium">Salario base *</label>
                        <input id="salario_base" type="number" step="0.01" min="0" wire:model="form.salario_base" required class="form-input">
                        @error('form.salario_base') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="salario_diario" class="block text-sm font-medium">Salario diario *</label>
                        <input id="salario_diario" type="number" step="0.01" min="0" wire:model="form.salario_diario" required class="form-input">
                        @error('form.salario_diario') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="registro_patronal" class="block text-sm font-medium">Registro patronal *</label>
                        <input id="registro_patronal" wire:model="form.registro_patronal" maxlength="100" required class="form-input">
                        @error('form.registro_patronal') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="correo_laboral" class="block text-sm font-medium">Correo laboral</label>
                        <input id="correo_laboral" type="email" wire:model="form.correo_laboral" maxlength="100" class="form-input">
                        @error('form.correo_laboral') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <label class="flex items-center gap-2 pt-6 text-sm font-medium">
                        <input type="checkbox" wire:model="form.activo" class="rounded border-slate-300">
                        Asignación activa
                    </label>
                </fieldset>
                <div class="flex gap-3">
                    <button type="submit" class="rounded-md bg-blue-700 px-4 py-2 font-medium text-white hover:bg-blue-800">
                        {{ $editingId ? 'Guardar cambios' : 'Registrar asignación' }}
                    </button>
                    @if ($editingId)
                        <button type="button" wire:click="cancelEdit" class="rounded-md border border-slate-300 px-4 py-2 font-medium hover:bg-slate-50">
                            Cancelar
                        </button>
                    @endif
                </div>
            </form>
        </section>
    @endif

    <section class="rounded-xl bg-white p-6 shadow-sm">
        <h2 class="mb-4 text-lg font-semibold">Asignaciones registradas</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 text-slate-600">
                    <tr>
                        <th class="px-3 py-2">Periodo</th>
                        <th class="px-3 py-2">Gerencia organizacional</th>
                        <th class="px-3 py-2">Gerencia histórica (sistema anterior)</th>
                        <th class="px-3 py-2">Departamento</th>
                        <th class="px-3 py-2">Obra</th>
                        <th class="px-3 py-2">Puesto</th>
                        <th class="px-3 py-2">Salarios</th>
                        <th class="px-3 py-2">Activo almacenado</th>
                        <th class="px-3 py-2">Vigencia</th>
                        <th class="px-3 py-2">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($historiales as $historial)
                        <tr wire:key="historial-{{ $historial->id }}" class="border-b border-slate-100">
                            <td class="px-3 py-3">
                                {{ $historial->fecha_inicio->format('d/m/Y') }}
                                — {{ $historial->fecha_fin?->format('d/m/Y') ?? 'Actual' }}
                            </td>
                            <td class="px-3 py-3">{{ $historial->gerenciaTrabajador?->nombre ?? '—' }}</td>
                            <td class="px-3 py-3">{{ $historial->gerencia?->nombre ?? '—' }}</td>
                            <td class="px-3 py-3">{{ $historial->departamento->nombre }}</td>
                            <td class="px-3 py-3">{{ $historial->obra->nombre }}</td>
                            <td class="px-3 py-3">{{ $historial->puesto->nombre }}</td>
                            <td class="px-3 py-3">
                                Base: ${{ number_format((float) $historial->salario_base, 2) }}<br>
                                Diario: ${{ number_format((float) $historial->salario_diario, 2) }}
                            </td>
                            <td class="px-3 py-3">{{ $historial->activo ? 'Sí' : 'No' }}</td>
                            <td class="px-3 py-3">
                                @php
                                    $vigenciaClasses = match ($historial->estado_vigencia) {
                                        'Activo' => 'bg-emerald-50 text-emerald-700',
                                        'Próximo' => 'bg-amber-50 text-amber-800',
                                        'Vencido' => 'bg-red-50 text-red-800',
                                        'Inactivo' => 'bg-slate-100 text-slate-600',
                                        default => 'bg-slate-100 text-slate-500',
                                    };
                                @endphp
                                <span class="rounded-full px-2.5 py-1 text-xs font-bold {{ $vigenciaClasses }}">{{ $historial->estado_vigencia }}</span>
                            </td>
                            <td class="px-3 py-3">
                                <div class="flex gap-3">
                                    @can('update', $historial)
                                        <button type="button" wire:click="edit({{ $historial->id }})" class="font-medium text-blue-700 hover:text-blue-900">Editar</button>
                                    @endcan
                                    @can('delete', $historial)
                                        <button type="button" wire:click="delete({{ $historial->id }})" wire:confirm="¿Dar de baja esta asignación laboral?" class="font-medium text-red-700 hover:text-red-900">Dar de baja</button>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="px-3 py-8 text-center text-slate-500">No hay historial laboral registrado.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
