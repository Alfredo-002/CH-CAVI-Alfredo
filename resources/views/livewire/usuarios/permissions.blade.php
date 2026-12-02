<div>
    <div class="mb-8">
        <h1 class="text-2xl font-semibold">Permisos de usuarios</h1>
        <p class="mt-1 text-sm text-slate-600">
            Los permisos aquí son ajustes individuales sobre los permisos base del tipo de cuenta.
        </p>
    </div>

    @if (session('status'))
        <div role="status" class="mb-6 rounded-md bg-green-50 p-3 text-sm text-green-800">{{ session('status') }}</div>
    @endif

    <section class="rounded-xl bg-white p-6 shadow-sm">
        <div class="max-w-xl">
            <label for="user" class="block text-sm font-medium">Cuenta</label>
            <select id="user" wire:model.live="selectedUserId" class="form-input">
                @foreach ($users as $user)
                    <option value="{{ $user->id }}">
                        {{ $user->name }} — {{ $user->tipoUsuario?->nombre ?? 'Sin tipo asignado' }}
                    </option>
                @endforeach
            </select>
        </div>

        @if ($selectedUserId)
            <div class="mt-8 overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200 text-slate-600">
                        <tr>
                            <th class="px-3 py-2">Módulo</th>
                            @foreach ($actions as $label)
                                <th class="px-3 py-2">{{ $label }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($modules as $module => $label)
                            <tr wire:key="module-{{ $module }}" class="border-b border-slate-100">
                                <th scope="row" class="px-3 py-3 font-medium">{{ $label }}</th>
                                @foreach ($actions as $action => $actionLabel)
                                    <td class="px-3 py-3">
                                        <input
                                            type="checkbox"
                                            wire:model="matrix.{{ $module }}.{{ $action }}"
                                            aria-label="{{ $actionLabel }}: {{ $label }}"
                                            @disabled(! $permissionScopes[$module][$action])
                                            title="{{ $permissionScopes[$module][$action] ? '' : 'Fuera del alcance asignado a esta cuenta.' }}"
                                            class="rounded border-slate-300 disabled:cursor-not-allowed disabled:opacity-40"
                                        >
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-6 flex flex-wrap gap-3">
                <button type="button" wire:click="save" class="rounded-md bg-blue-700 px-4 py-2 font-medium text-white hover:bg-blue-800">
                    Guardar permisos
                </button>
                <button type="button" wire:click="restoreDefaults" wire:confirm="¿Restaurar los permisos base del tipo de usuario?" class="rounded-md border border-slate-300 px-4 py-2 font-medium hover:bg-slate-50">
                    Restaurar permisos del tipo
                </button>
            </div>
        @else
            <p class="mt-8 text-sm text-slate-600">No hay cuentas de acceso para configurar.</p>
        @endif
    </section>
</div>
