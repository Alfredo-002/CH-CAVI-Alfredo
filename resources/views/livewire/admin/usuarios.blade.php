<div class="relative min-h-screen overflow-hidden bg-slate-50">
    <div
        aria-hidden="true"
        class="pointer-events-none absolute inset-0 overflow-hidden"
    >
        <div class="absolute -right-56 -top-72 h-[560px] w-[560px] rotate-45 bg-red-950"></div>
        <div class="absolute -right-32 -top-64 h-[520px] w-[520px] rotate-45 border-2 border-red-700/20"></div>
        <div class="absolute -bottom-80 -left-64 h-[560px] w-[560px] rotate-45 bg-red-950/95"></div>
        <div class="absolute left-[42%] top-[18%] h-80 w-80 rotate-45 border border-slate-200/60"></div>
    </div>

    <div class="relative flex min-h-screen">
        <aside class="flex w-72 shrink-0 flex-col border-r border-slate-200/80 bg-white/95 shadow-xl shadow-slate-900/5 backdrop-blur-xl">
            <div class="border-b border-slate-100 px-7 py-8">
                <div class="flex items-center gap-4">
                    <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-red-900 text-xl font-black text-white shadow-lg shadow-red-900/20">
                        GC
                    </div>

                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.22em] text-red-800">
                            Grupo CAVI
                        </p>

                        <p class="mt-1 text-sm font-semibold text-slate-900">
                            Capital Humano
                        </p>
                    </div>
                </div>

                <div class="mt-8">
                    <p class="text-xs font-semibold uppercase tracking-[0.25em] text-slate-400">
                        Zona administrativa
                    </p>

                    <h2 class="mt-1 text-2xl font-black tracking-tight text-slate-950">
                        Usuarios
                    </h2>

                    <div class="mt-3 h-1 w-12 rounded-full bg-red-800"></div>
                </div>
            </div>

            <nav class="flex-1 space-y-1.5 px-4 py-6">
                @foreach ([
                    'inicio' => 'Inicio',
                    'usuarios' => 'Usuarios',
                ] as $key => $label)
                    <button
                        type="button"
                        wire:click="openSection('{{ $key }}')"
                        class="{{ $section === $key
                            ? 'flex w-full items-center gap-3 rounded-xl bg-red-900 px-4 py-3 text-left text-sm font-semibold text-white shadow-md shadow-red-900/15'
                            : 'flex w-full items-center gap-3 rounded-xl px-4 py-3 text-left text-sm font-medium text-slate-600 transition hover:bg-red-50 hover:text-red-900' }}"
                    >
                        {{ $label }}
                    </button>
                @endforeach

                <button
                    type="button"
                    wire:click="openSection('reportes')"
                    class="{{ $section === 'reportes'
                        ? 'flex w-full items-center gap-3 rounded-xl bg-red-900 px-4 py-3 text-left text-sm font-semibold text-white shadow-md shadow-red-900/15'
                        : 'flex w-full items-center gap-3 rounded-xl px-4 py-3 text-left text-sm font-medium text-slate-600 transition hover:bg-red-50 hover:text-red-900' }}"
                >
                    Reportes
                </button>
            </nav>

            <div class="border-t border-slate-100 p-4">
                <div class="rounded-2xl bg-slate-50 p-4">
                    <p class="truncate text-sm font-semibold text-slate-900">
                        {{ auth()->user()->name }}
                    </p>

                    <p class="mt-1 text-xs text-slate-500">
                        {{ auth()->user()->gerencia?->nombre ?? 'Sin gerencia' }}
                    </p>

                    <form
                        method="POST"
                        action="{{ route('logout') }}"
                        class="mt-4"
                    >
                        @csrf

                        <button
                            type="submit"
                            class="w-full rounded-lg border border-red-100 bg-red-50 px-3 py-2 text-sm font-semibold text-red-800 hover:bg-red-100"
                        >
                            Cerrar sesión
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <section class="relative min-w-0 flex-1">
            <header class="border-b border-slate-200/80 bg-white/80 px-10 py-5 backdrop-blur-xl">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.23em] text-red-800">
                            Sistema de Información
                        </p>

                        <p class="mt-1 text-sm font-medium text-slate-500">
                            Administración de capital humano
                        </p>
                    </div>

                    <p class="text-sm font-semibold text-slate-900">
                        {{ auth()->user()->name }}
                    </p>
                </div>
            </header>

            <main class="px-10 py-8">
                @if (session('status'))
                    <div
                        role="status"
                        class="mb-6 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-800"
                    >
                        {{ session('status') }}
                    </div>
                @endif

                @if ($section === 'reportes')
                    <livewire:reportes.generador />
                @endif

                {{-- Inicio --}}
                @if ($section === 'inicio')
                    <div class="mb-8 flex items-end justify-between">
                        <div>
                            <h1 class="text-3xl font-black tracking-tight text-slate-950">
                                Inicio administrativo
                            </h1>

                            <p class="mt-2 text-sm text-slate-600">
                                Resumen global de cuentas, gerencias y accesos.
                            </p>
                        </div>

                        <button
                            type="button"
                            wire:click="create"
                            class="rounded-xl bg-red-900 px-5 py-3 text-sm font-bold text-white shadow-lg shadow-red-900/20 hover:bg-red-950"
                        >
                            Nuevo usuario
                        </button>
                    </div>

                    <div class="grid grid-cols-4 gap-5">
                        <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
                            <p class="text-xs font-bold uppercase tracking-[0.18em] text-slate-400">
                                Usuarios
                            </p>

                            <p class="mt-3 text-3xl font-black text-slate-950">
                                {{ $totalUsers }}
                            </p>
                        </div>

                        <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
                            <p class="text-xs font-bold uppercase tracking-[0.18em] text-slate-400">
                                Administradores
                            </p>

                            <p class="mt-3 text-3xl font-black text-slate-950">
                                {{ $administratorCount }}
                            </p>
                        </div>

                        <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
                            <p class="text-xs font-bold uppercase tracking-[0.18em] text-slate-400">
                                Sin trabajador
                            </p>

                            <p class="mt-3 text-3xl font-black text-slate-950">
                                {{ $withoutWorkerCount }}
                            </p>
                        </div>

                        <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
                            <p class="text-xs font-bold uppercase tracking-[0.18em] text-slate-400">
                                Gerencias
                            </p>

                            <p class="mt-3 text-3xl font-black text-slate-950">
                                {{ $usersByGerencia->count() }}
                            </p>
                        </div>
                    </div>

                    <div class="mt-6 grid grid-cols-[1.25fr_.75fr] gap-6">
                        <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm">
                            <h2 class="text-sm font-bold text-slate-950">
                                Usuarios por gerencia
                            </h2>

                            <div class="mt-5 space-y-3">
                                @forelse ($usersByGerencia as $gerencia)
                                    <div>
                                        <div class="mb-1 flex justify-between text-sm">
                                            <span class="font-medium text-slate-700">
                                                {{ $gerencia->nombre }}
                                            </span>

                                            <span class="font-bold text-slate-950">
                                                {{ $gerencia->usuarios_count }}
                                            </span>
                                        </div>

                                        <div class="h-2 rounded-full bg-slate-100">
                                            <div
                                                class="h-2 rounded-full bg-red-800"
                                                style="width: {{ $totalUsers > 0
                                                    ? min(100, ($gerencia->usuarios_count / $totalUsers) * 100)
                                                    : 0 }}%"
                                            ></div>
                                        </div>
                                    </div>
                                @empty
                                    <p class="text-sm text-slate-500">
                                        No hay gerencias registradas.
                                    </p>
                                @endforelse
                            </div>
                        </section>

                        <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm">
                            <h2 class="text-sm font-bold text-slate-950">
                                Creaciones recientes
                            </h2>

                            <div class="mt-4 divide-y divide-slate-100">
                                @forelse ($recentUsers as $user)
                                    <div class="py-3">
                                        <p class="text-sm font-semibold text-slate-900">
                                            {{ $user->name }}
                                        </p>

                                        <p class="mt-1 text-xs text-slate-500">
                                            {{ $user->usuario }}
                                            ·
                                            {{ $user->gerencia?->nombre ?? 'Sin gerencia' }}
                                        </p>
                                    </div>
                                @empty
                                    <p class="mt-4 text-sm text-slate-500">
                                        No hay cuentas registradas.
                                    </p>
                                @endforelse
                            </div>
                        </section>
                    </div>
                @endif

                {{-- Usuarios --}}
                @if ($section === 'usuarios')
                    <div class="mb-6 flex items-end justify-between">
                        <div>
                            <h1 class="text-3xl font-black tracking-tight text-slate-950">
                                Usuarios
                            </h1>

                            <p class="mt-2 text-sm text-slate-600">
                                Consulta, creación y edición de cuentas autorizadas.
                            </p>
                        </div>

                        <button
                            type="button"
                            wire:click="create"
                            class="rounded-xl bg-red-900 px-5 py-3 text-sm font-bold text-white shadow-lg shadow-red-900/20 hover:bg-red-950"
                        >
                            Nuevo usuario
                        </button>
                    </div>

                    <section class="mb-5 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
                        <div class="grid grid-cols-[1.5fr_1fr_1fr_1fr_120px] gap-3">
                            <input
                                type="search"
                                wire:model.live.debounce.300ms="search"
                                placeholder="Buscar nombre, usuario, correo, gerencia, tipo o NT"
                                class="rounded-xl border-slate-200 bg-slate-50 px-4 py-3 text-sm focus:border-red-800 focus:ring-red-800"
                            >

                            <select
                                wire:model.live="gerenciaFilter"
                                class="rounded-xl border-slate-200 bg-slate-50 px-3 py-3 text-sm"
                            >
                                <option value="">Todas las gerencias</option>

                                @foreach ($gerencias as $gerencia)
                                    <option value="{{ $gerencia->id }}">
                                        {{ $gerencia->nombre }}
                                    </option>
                                @endforeach
                            </select>

                            <select
                                wire:model.live="tipoFilter"
                                class="rounded-xl border-slate-200 bg-slate-50 px-3 py-3 text-sm"
                            >
                                <option value="">Todos los tipos</option>

                                @foreach ($tiposUsuarioFiltro as $tipo)
                                    <option value="{{ $tipo->id }}">
                                        {{ $tipo->nombre }}
                                    </option>
                                @endforeach
                            </select>

                            <select
                                wire:model.live="trabajadorFilter"
                                class="rounded-xl border-slate-200 bg-slate-50 px-3 py-3 text-sm"
                            >
                                <option value="">Todos los vínculos</option>
                                <option value="with">Con trabajador</option>
                                <option value="without">Sin trabajador</option>
                            </select>

                            <select
                                wire:model.live="perPage"
                                class="rounded-xl border-slate-200 bg-slate-50 px-3 py-3 text-sm"
                            >
                                <option value="10">10 filas</option>
                                <option value="25">25 filas</option>
                                <option value="50">50 filas</option>
                            </select>
                        </div>
                    </section>

                    @if ($showForm)
                        <section class="mb-5 rounded-2xl border border-red-100 bg-white p-6 shadow-sm">
                            <div class="mb-5 flex items-center justify-between">
                                <h2 class="text-lg font-black text-slate-950">
                                    {{ $editingId ? 'Editar usuario' : 'Crear usuario' }}
                                </h2>

                                <button
                                    type="button"
                                    wire:click="cancelForm"
                                    class="text-sm font-semibold text-slate-500 hover:text-slate-900"
                                >
                                    Cerrar
                                </button>
                            </div>

                            <form
                                wire:submit="save"
                                class="grid grid-cols-1 gap-5 md:grid-cols-2"
                            >
                                <div class="md:col-span-2">
                                    <label class="text-sm font-semibold text-slate-700">
                                        Trabajador asociado
                                    </label>

                                    <select
                                        wire:model.live="form.trabajador_id"
                                        class="mt-2 w-full rounded-xl border-slate-200 px-4 py-3 text-sm"
                                    >
                                        <option value="">Sin trabajador</option>

                                        @foreach ($availableWorkers as $worker)
                                            <option value="{{ $worker->id }}">
                                                {{ $worker->nt }}
                                                ·
                                                {{ $worker->nombre }}
                                                {{ $worker->apellido_paterno }}
                                            </option>
                                        @endforeach
                                    </select>

                                    @error('form.trabajador_id')
                                        <p class="mt-1 text-xs text-red-700">
                                            {{ $message }}
                                        </p>
                                    @enderror
                                </div>

                                <div>
                                    <label class="text-sm font-semibold text-slate-700">
                                        Nombre completo
                                    </label>

                                    <input
                                        type="text"
                                        wire:model="form.name"
                                        maxlength="255"
                                        class="mt-2 w-full rounded-xl border-slate-200 px-4 py-3 text-sm"
                                    >

                                    @error('form.name')
                                        <p class="mt-1 text-xs text-red-700">
                                            {{ $message }}
                                        </p>
                                    @enderror
                                </div>

                                <div>
                                    <label class="text-sm font-semibold text-slate-700">
                                        Usuario
                                    </label>

                                    <input
                                        type="text"
                                        wire:model="form.usuario"
                                        maxlength="20"
                                        class="mt-2 w-full rounded-xl border-slate-200 px-4 py-3 text-sm"
                                    >

                                    @error('form.usuario')
                                        <p class="mt-1 text-xs text-red-700">
                                            {{ $message }}
                                        </p>
                                    @enderror
                                </div>

                                <div>
                                    <label class="text-sm font-semibold text-slate-700">
                                        Correo
                                    </label>

                                    <input
                                        type="email"
                                        wire:model="form.email"
                                        maxlength="255"
                                        class="mt-2 w-full rounded-xl border-slate-200 px-4 py-3 text-sm"
                                    >

                                    @error('form.email')
                                        <p class="mt-1 text-xs text-red-700">
                                            {{ $message }}
                                        </p>
                                    @enderror
                                </div>

                                <div>
                                    <label class="text-sm font-semibold text-slate-700">
                                        Gerencia
                                    </label>

                                    <select
                                        wire:model="form.gerencia_id"
                                        class="mt-2 w-full rounded-xl border-slate-200 px-4 py-3 text-sm"
                                    >
                                        <option value="">Seleccionar gerencia</option>

                                        @foreach ($gerencias as $gerencia)
                                            @if ($gerencia->nombre !== 'Admin' || ($editingId === auth()->id() && auth()->user()->isCentralAdmin()))
                                                <option value="{{ $gerencia->id }}">
                                                    {{ $gerencia->nombre }}
                                                </option>
                                            @endif
                                        @endforeach
                                    </select>

                                    @error('form.gerencia_id')
                                        <p class="mt-1 text-xs text-red-700">
                                            {{ $message }}
                                        </p>
                                    @enderror
                                </div>

                                <div>
                                    <label class="text-sm font-semibold text-slate-700">
                                        Tipo de usuario
                                    </label>

                                    <select
                                        wire:model="form.tipo_usuario_id"
                                        class="mt-2 w-full rounded-xl border-slate-200 px-4 py-3 text-sm"
                                    >
                                        <option value="">Seleccionar tipo</option>

                                        @foreach ($tiposUsuario as $tipo)
                                            <option
                                                value="{{ $tipo->id }}"
                                                @disabled(! in_array($tipo->nombre, [\App\Models\User::TIPO_ADMINISTRADOR, \App\Models\User::TIPO_CONSULTA], true))
                                            >
                                                {{ in_array($tipo->nombre, [\App\Models\User::TIPO_ADMINISTRADOR, \App\Models\User::TIPO_CONSULTA], true) ? $tipo->nombre : $tipo->nombre.' (legacy; no asignable)' }}
                                            </option>
                                        @endforeach
                                    </select>

                                    @error('form.tipo_usuario_id')
                                        <p class="mt-1 text-xs text-red-700">
                                            {{ $message }}
                                        </p>
                                    @enderror
                                </div>

                                <div>
                                    <label class="text-sm font-semibold text-slate-700">
                                        {{ $editingId
                                            ? 'Nueva contraseña (opcional)'
                                            : 'Contraseña' }}
                                    </label>

                                    <input
                                        type="password"
                                        wire:model="form.password"
                                        autocomplete="new-password"
                                        class="mt-2 w-full rounded-xl border-slate-200 px-4 py-3 text-sm"
                                    >

                                    @error('form.password')
                                        <p class="mt-1 text-xs text-red-700">
                                            {{ $message }}
                                        </p>
                                    @enderror
                                </div>

                                <div>
                                    <label class="text-sm font-semibold text-slate-700">
                                        Confirmar contraseña
                                    </label>

                                    <input
                                        type="password"
                                        wire:model="form.password_confirmation"
                                        autocomplete="new-password"
                                        class="mt-2 w-full rounded-xl border-slate-200 px-4 py-3 text-sm"
                                    >
                                </div>

                                <div class="md:col-span-2 flex justify-end gap-3">
                                    <button
                                        type="button"
                                        wire:click="cancelForm"
                                        class="rounded-xl border border-slate-200 px-5 py-3 text-sm font-bold text-slate-700 hover:bg-slate-50"
                                    >
                                        Cancelar
                                    </button>

                                    <button
                                        type="submit"
                                        class="rounded-xl bg-red-900 px-5 py-3 text-sm font-bold text-white shadow-md hover:bg-red-950"
                                    >
                                        {{ $editingId
                                            ? 'Guardar cambios'
                                            : 'Crear cuenta' }}
                                    </button>
                                </div>
                            </form>
                        </section>
                    @endif

                    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                                    <tr>
                                        <th class="px-5 py-4">ID</th>
                                        <th class="px-5 py-4">Nombre</th>
                                        <th class="px-5 py-4">Usuario</th>
                                        <th class="px-5 py-4">Correo</th>
                                        <th class="px-5 py-4">Trabajador</th>
                                        <th class="px-5 py-4">Gerencia</th>
                                        <th class="px-5 py-4">Tipo</th>
                                        <th class="px-5 py-4">Creación</th>
                                        <th class="px-5 py-4">Acciones</th>
                                    </tr>
                                </thead>

                                <tbody class="divide-y divide-slate-100">
                                    @forelse ($users as $user)
                                        <tr
                                            wire:key="user-{{ $user->id }}"
                                            class="hover:bg-slate-50/60"
                                        >
                                            <td class="px-5 py-4 text-slate-500">
                                                #{{ $user->id }}
                                            </td>

                                            <td class="px-5 py-4 font-semibold text-slate-950">
                                                {{ $user->name }}
                                            </td>

                                            <td class="px-5 py-4 text-slate-700">
                                                {{ $user->usuario }}
                                            </td>

                                            <td class="px-5 py-4 text-slate-700">
                                                {{ $user->email }}
                                            </td>

                                            <td class="px-5 py-4 text-slate-700">
                                                @if ($user->trabajador)
                                                    <span class="font-medium">
                                                        {{ $user->trabajador->nt }}
                                                    </span>

                                                    <span class="block text-xs text-slate-500">
                                                        {{ $user->trabajador->nombre }}
                                                        {{ $user->trabajador->apellido_paterno }}
                                                    </span>
                                                @else
                                                    <span class="text-slate-400">
                                                        Sin asignar
                                                    </span>
                                                @endif
                                            </td>

                                            <td class="px-5 py-4">
                                                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-700">
                                                    {{ $user->gerencia?->nombre ?? 'Sin gerencia' }}
                                                </span>
                                            </td>

                                            <td class="px-5 py-4">
                                                <span
                                                    class="rounded-full px-2.5 py-1 text-xs font-bold {{ $user->tipoUsuario?->nombre === 'Administrador'
                                                        ? 'bg-red-50 text-red-800'
                                                        : 'bg-blue-50 text-blue-800' }}"
                                                >
                                                    {{ $user->tipoUsuario?->nombre ?? 'Sin tipo' }}
                                                </span>
                                            </td>

                                            <td class="px-5 py-4 text-xs text-slate-500">
                                                {{ $user->created_at?->format('d/m/Y') }}
                                            </td>

                                            <td class="px-5 py-4">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <button
                                                        type="button"
                                                        wire:click="viewInformation({{ $user->id }})"
                                                        class="rounded-lg border border-red-100 bg-red-50 px-3 py-2 text-xs font-bold text-red-800 hover:bg-red-100"
                                                    >
                                                        Ver información
                                                    </button>

                                                    <button
                                                        type="button"
                                                        wire:click="edit({{ $user->id }})"
                                                        class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-bold text-slate-700 hover:border-red-200 hover:text-red-800"
                                                    >
                                                        Editar usuario
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td
                                                colspan="9"
                                                class="px-5 py-12 text-center text-sm text-slate-500"
                                            >
                                                No se encontraron usuarios con los filtros seleccionados.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <div class="border-t border-slate-100 px-5 py-4">
                            {{ $users->links() }}
                        </div>
                    </section>

                    @if ($viewingUser)
                        <div
                            class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-950/60 p-4 sm:p-6"
                            role="dialog"
                            aria-modal="true"
                            aria-labelledby="user-information-title"
                            wire:keydown.escape.window="closeInformation"
                        >
                            <section class="my-auto w-full max-w-3xl overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-2xl">
                                <header class="flex items-start justify-between gap-4 border-b border-slate-100 bg-slate-50 px-6 py-5 sm:px-8">
                                    <div>
                                        <p class="text-xs font-bold uppercase tracking-[0.18em] text-red-800">
                                            Cuenta de usuario
                                        </p>

                                        <h2
                                            id="user-information-title"
                                            class="mt-1 text-xl font-black text-slate-950"
                                        >
                                            Ver información
                                        </h2>
                                    </div>

                                    <button
                                        type="button"
                                        wire:click="closeInformation"
                                        aria-label="Cerrar información del usuario"
                                        class="rounded-lg p-2 text-slate-500 transition hover:bg-white hover:text-slate-900"
                                    >
                                        <span aria-hidden="true" class="text-xl leading-none">&times;</span>
                                    </button>
                                </header>

                                <div class="max-h-[70vh] space-y-5 overflow-y-auto px-6 py-6 sm:px-8">
                                    <section class="rounded-2xl border border-slate-200 bg-white p-5">
                                        <h3 class="text-sm font-bold text-slate-900">
                                            Datos de la cuenta
                                        </h3>

                                        <dl class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                                            <div>
                                                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Nombre</dt>
                                                <dd class="mt-1 break-words text-sm font-medium text-slate-900">{{ $viewingUser->name }}</dd>
                                            </div>
                                            <div>
                                                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Usuario</dt>
                                                <dd class="mt-1 break-words text-sm font-medium text-slate-900">{{ $viewingUser->usuario }}</dd>
                                            </div>
                                            <div>
                                                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Correo electrónico</dt>
                                                <dd class="mt-1 break-words text-sm font-medium text-slate-900">{{ $viewingUser->email }}</dd>
                                            </div>
                                            <div>
                                                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Gerencia de acceso</dt>
                                                <dd class="mt-1 break-words text-sm font-medium text-slate-900">{{ $viewingUser->gerencia?->nombre ?? 'Sin gerencia' }}</dd>
                                            </div>
                                            <div>
                                                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Tipo de usuario</dt>
                                                <dd class="mt-1 break-words text-sm font-medium text-slate-900">{{ $viewingUser->tipoUsuario?->nombre ?? 'Sin tipo' }}</dd>
                                            </div>
                                            <div>
                                                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Trabajador asociado</dt>
                                                <dd class="mt-1 break-words text-sm font-medium text-slate-900">
                                                    @if ($viewingUser->trabajador)
                                                        {{ trim(implode(' ', array_filter([
                                                            $viewingUser->trabajador->nombre,
                                                            $viewingUser->trabajador->apellido_paterno,
                                                            $viewingUser->trabajador->apellido_materno,
                                                        ]))) }}
                                                    @else
                                                        Sin trabajador asociado
                                                    @endif
                                                </dd>
                                            </div>
                                            @if ($viewingUser->trabajador?->nt)
                                                <div>
                                                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Número de trabajador (NT)</dt>
                                                    <dd class="mt-1 break-words text-sm font-medium text-slate-900">{{ $viewingUser->trabajador->nt }}</dd>
                                                </div>
                                            @endif
                                            <div>
                                                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Fecha de creación</dt>
                                                <dd class="mt-1 break-words text-sm font-medium text-slate-900">{{ $viewingUser->created_at?->format('d/m/Y H:i') ?? 'No disponible' }}</dd>
                                            </div>
                                        </dl>
                                    </section>

                                    <section class="rounded-2xl border border-slate-200 bg-white p-5">
                                        <h3 class="text-sm font-bold text-slate-900">
                                            Permisos asignados
                                        </h3>

                                        @if ($viewingPermissions !== [])
                                            <ul class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                                                @foreach ($viewingPermissions as $permission)
                                                    <li class="rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-700">
                                                        <span class="font-semibold text-slate-900">{{ $permission['module'] }}</span>
                                                        <span class="text-slate-500">· {{ $permission['action'] }}</span>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        @else
                                            <p class="mt-3 rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-500">
                                                Sin permisos asignados.
                                            </p>
                                        @endif
                                    </section>
                                </div>

                                <footer class="flex justify-end border-t border-slate-100 bg-slate-50 px-6 py-4 sm:px-8">
                                    <button
                                        type="button"
                                        wire:click="closeInformation"
                                        class="rounded-xl bg-red-900 px-5 py-2.5 text-sm font-bold text-white transition hover:bg-red-950"
                                    >
                                        Cerrar
                                    </button>
                                </footer>
                            </section>
                        </div>
                    @endif
                @endif

            </main>
        </section>
    </div>
</div> 