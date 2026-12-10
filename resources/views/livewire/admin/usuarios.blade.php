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
                    'expedientes' => 'Expedientes',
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
                                                <div class="flex items-center gap-2">
                                                    <button
                                                        type="button"
                                                        wire:click="edit({{ $user->id }})"
                                                        class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-bold text-slate-700 hover:border-red-200 hover:text-red-800"
                                                    >
                                                        Editar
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
                @endif

                {{-- Expedientes --}}
                @if ($section === 'expedientes')
                    <div class="mb-7 flex flex-col gap-5 xl:flex-row xl:items-end xl:justify-between">
                        <div>
                            <div class="mb-3 inline-flex items-center gap-2 rounded-full border border-red-100 bg-red-50 px-3 py-1">
                                <span class="h-2 w-2 rounded-full bg-red-800"></span>

                                <span class="text-xs font-bold uppercase tracking-[0.18em] text-red-800">
                                    Capital Humano
                                </span>
                            </div>

                            <h1 class="text-3xl font-black tracking-tight text-slate-950">
                                Expedientes de trabajadores
                            </h1>

                            <p class="mt-2 text-sm text-slate-600">
                                Consulta los trabajadores registrados y abre su expediente completo.
                            </p>
                        </div>

                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                            <div class="w-full rounded-2xl border border-slate-200 bg-white px-5 py-4 text-left shadow-sm sm:w-auto sm:min-w-56 sm:text-right">
                                <p class="text-xs font-bold uppercase tracking-wider text-slate-400">
                                    Expedientes encontrados
                                </p>

                                <p class="mt-1 text-3xl font-black text-red-900">
                                    {{ number_format($workers->total()) }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <section class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-xl shadow-slate-900/5">
                        <div class="border-b border-slate-100 px-5 py-6 sm:px-7">
                            <div class="flex items-center gap-4">
                                <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-red-900 text-white shadow-lg shadow-red-900/20">
                                    <svg
                                        class="h-7 w-7"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                        aria-hidden="true"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="1.8"
                                            d="M9 5h6m-5-2h4a2 2 0 012 2v1h2a2 2 0 012 2v12H4V8a2 2 0 012-2h2V5a2 2 0 012-2Zm-2 8h8m-8 4h5"
                                        />
                                    </svg>
                                </div>

                                <div>
                                    <h2 class="text-xl font-bold text-slate-950">
                                        Expedientes de trabajadores
                                    </h2>

                                    <p class="mt-1 text-sm text-slate-500">
                                        Información laboral y acceso al expediente individual.
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="border-b border-slate-100 bg-slate-50/60 px-5 py-5 sm:px-7">
                            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between lg:gap-6">
                                <div class="flex flex-wrap items-center gap-3">
                                    <label
                                        for="workerPerPage"
                                        class="text-sm font-medium text-slate-600"
                                    >
                                        Mostrar
                                    </label>

                                    <select
                                        id="workerPerPage"
                                        wire:model.live="workerPerPage"
                                        class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 outline-none transition focus:border-red-700 focus:ring-4 focus:ring-red-700/10"
                                    >
                                        <option value="10">10</option>
                                        <option value="25">25</option>
                                        <option value="50">50</option>
                                        <option value="100">100</option>
                                    </select>

                                    <span class="text-sm text-slate-500">
                                        registros
                                    </span>
                                </div>

                                <div class="relative w-full lg:max-w-[430px]">
                                    <svg
                                        class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                        aria-hidden="true"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="1.8"
                                            d="m21 21-4.3-4.3m1.3-5.7a7 7 0 1 1-14 0 7 7 0 0 1 14 0Z"
                                        />
                                    </svg>

                                    <input
                                        type="search"
                                        wire:model.live.debounce.350ms="workerSearch"
                                        placeholder="Buscar por nombre, NT, NSS, CURP u obra..."
                                        aria-label="Buscar expedientes"
                                        class="w-full rounded-xl border border-slate-200 bg-white py-3 pl-12 pr-4 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-red-700 focus:ring-4 focus:ring-red-700/10"
                                    >
                                </div>
                            </div>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="min-w-[1050px] w-full divide-y divide-slate-200 text-left">
                                <thead class="bg-slate-50/80">
                                    <tr class="text-xs font-bold uppercase tracking-[0.08em] text-slate-500">
                                        <th scope="col" class="w-20 px-6 py-4">
                                            #
                                        </th>

                                        <th scope="col" class="px-6 py-4">
                                            Nombre
                                        </th>

                                        <th scope="col" class="px-6 py-4">
                                            NT
                                        </th>

                                        <th scope="col" class="px-6 py-4">
                                            NSS
                                        </th>

                                        <th scope="col" class="px-6 py-4">
                                            Obra
                                        </th>

                                        <th scope="col" class="px-6 py-4 text-right">
                                            Acciones
                                        </th>
                                    </tr>
                                </thead>

                                <tbody class="divide-y divide-slate-100 bg-white">
                                    @forelse ($workers as $worker)
                                        @php
                                            $historialActual = $worker
                                                ->historialLaboral
                                                ->first();

                                            $obraActual = $historialActual?->obra;

                                            $inicial = mb_strtoupper(
                                                mb_substr(
                                                    $worker->nombre ?: '?',
                                                    0,
                                                    1
                                                )
                                            );
                                        @endphp

                                        <tr
                                            wire:key="admin-worker-{{ $worker->id }}"
                                            class="transition hover:bg-red-50/40"
                                        >
                                            <td class="px-6 py-4 text-sm font-medium text-slate-400">
                                                {{ $workers->firstItem() + $loop->index }}
                                            </td>

                                            <td class="px-6 py-4">
                                                <div class="flex items-center gap-3">
                                                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-red-50 text-sm font-black text-red-800">
                                                        {{ $inicial }}
                                                    </div>

                                                    <div class="min-w-0">
                                                        <p class="font-semibold uppercase text-slate-900">
                                                            {{ $worker->apellido_paterno }}
                                                            {{ $worker->apellido_materno }}
                                                            {{ $worker->nombre }}
                                                        </p>

                                                        <p class="mt-1 text-xs text-slate-400">
                                                            CURP:
                                                            {{ $worker->curp ?: 'Sin CURP' }}
                                                        </p>
                                                    </div>
                                                </div>
                                            </td>

                                            <td class="px-6 py-4">
                                                <span class="inline-flex rounded-lg bg-slate-100 px-3 py-1.5 text-sm font-bold text-slate-700">
                                                    {{ $worker->nt ?: 'Sin NT' }}
                                                </span>
                                            </td>

                                            <td class="px-6 py-4 text-sm font-medium text-slate-700">
                                                {{ $worker->nss ?: 'Sin NSS' }}
                                            </td>

                                            <td class="px-6 py-4">
                                                @if ($obraActual)
                                                    <div>
                                                        <p class="text-sm font-semibold text-slate-800">
                                                            {{ $obraActual->nombre }}
                                                        </p>

                                                        @php
                                                            $vigenciaClasses = match ($historialActual?->estado_vigencia) {
                                                                'Activo' => 'bg-emerald-50 text-emerald-700',
                                                                'Próximo' => 'bg-amber-50 text-amber-800',
                                                                'Vencido' => 'bg-red-50 text-red-800',
                                                                'Inactivo' => 'bg-slate-100 text-slate-600',
                                                                default => 'bg-slate-100 text-slate-500',
                                                            };
                                                        @endphp
                                                        <span class="mt-1 inline-flex rounded-full px-2.5 py-1 text-[11px] font-bold {{ $vigenciaClasses }}">
                                                            {{ $historialActual?->estado_vigencia ?? 'Sin historial' }}
                                                        </span>
                                                    </div>
                                                @else
                                                    <span class="text-sm text-slate-400">
                                                        Sin obra asignada
                                                    </span>
                                                @endif
                                            </td>

                                            <td class="px-6 py-4 text-right">
                                                @can('view', $worker)
                                                    <a
                                                        href="{{ route('trabajadores.expediente', $worker) }}"
                                                        class="inline-flex items-center gap-2 rounded-xl bg-red-900 px-4 py-2.5 text-xs font-bold text-white shadow-md shadow-red-900/15 transition hover:bg-red-800 focus:outline-none focus:ring-4 focus:ring-red-700/20"
                                                    >
                                                        <svg
                                                            class="h-4 w-4"
                                                            fill="none"
                                                            stroke="currentColor"
                                                            viewBox="0 0 24 24"
                                                            aria-hidden="true"
                                                        >
                                                            <path
                                                                stroke-linecap="round"
                                                                stroke-linejoin="round"
                                                                stroke-width="1.8"
                                                                d="M9 12h6m-6 4h4m-5-12h8l4 4v12H4V4h4Zm8 0v4h4"
                                                            />
                                                        </svg>

                                                        Abrir expediente
                                                    </a>
                                                @else
                                                    <span class="inline-flex rounded-full bg-slate-100 px-3 py-2 text-xs font-bold text-slate-400">
                                                        Sin permiso
                                                    </span>
                                                @endcan
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td
                                                colspan="6"
                                                class="px-6 py-20 text-center"
                                            >
                                                <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                                    <svg
                                                        class="h-8 w-8"
                                                        fill="none"
                                                        stroke="currentColor"
                                                        viewBox="0 0 24 24"
                                                        aria-hidden="true"
                                                    >
                                                        <path
                                                            stroke-linecap="round"
                                                            stroke-linejoin="round"
                                                            stroke-width="1.7"
                                                            d="M9 5h6m-7 4h8m-8 4h5M6 3h12a2 2 0 012 2v16H4V5a2 2 0 012-2Z"
                                                        />
                                                    </svg>
                                                </div>

                                                <p class="mt-5 font-semibold text-slate-700">
                                                    No se encontraron expedientes
                                                </p>

                                                <p class="mt-2 text-sm text-slate-500">
                                                    Cambia la búsqueda o verifica que existan trabajadores registrados.
                                                </p>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <div class="border-t border-slate-100 bg-slate-50/50 px-5 py-5 sm:px-7">
                            <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between md:gap-6">
                                <p class="text-sm text-slate-500">
                                    @if ($workers->total() > 0)
                                        Mostrando

                                        <span class="font-semibold text-slate-700">
                                            {{ $workers->firstItem() }}
                                        </span>

                                        a

                                        <span class="font-semibold text-slate-700">
                                            {{ $workers->lastItem() }}
                                        </span>

                                        de

                                        <span class="font-semibold text-slate-700">
                                            {{ number_format($workers->total()) }}
                                        </span>

                                        expedientes
                                    @else
                                        No hay expedientes para mostrar
                                    @endif
                                </p>

                                @if ($workers->hasPages())
                                    <div>
                                        {{ $workers->links() }}
                                    </div>
                                @endif
                            </div>
                        </div>
                    </section>
                @endif

            </main>
        </section>
    </div>
</div> 