<?php

namespace App\Livewire\Usuarios;

use App\Models\User;
use App\Support\AccessControl;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class Permissions extends Component
{
    public ?int $selectedUserId = null;

    public array $matrix = [];

    public function mount(?int $user = null): void
    {
        $this->authorizeAdministrator();

        $selected = $user !== null
            ? User::query()->find($user)
            : null;

        $this->selectedUserId = $selected?->id
            ?? User::query()->orderBy('id')->value('id');
        $this->loadMatrix();
    }

    public function updatedSelectedUserId(): void
    {
        $this->authorizeAdministrator();
        $this->loadMatrix();
    }

    public function save(): void
    {
        $this->authorizeAdministrator();

        $user = User::query()->findOrFail($this->selectedUserId);
        $this->validateMatrix($user);
        $matrix = $this->matrix;

        DB::transaction(function () use ($user, $matrix): void {
            foreach (AccessControl::MODULES as $module => $moduleLabel) {
                foreach (AccessControl::ACTIONS as $action => $actionLabel) {
                    if (! app(AccessControl::class)->isActionInScope($user, $module, $action)) {
                        $user->permissions()
                            ->where('module', $module)
                            ->where('action', $action)
                            ->delete();

                        continue;
                    }

                    $user->permissions()->updateOrCreate(
                        ['module' => $module, 'action' => $action],
                        ['allowed' => $matrix[$module][$action]],
                    );
                }
            }
        });

        session()->flash('status', 'Permisos individuales guardados.');
        $this->loadMatrix();
    }

    public function restoreDefaults(): void
    {
        $this->authorizeAdministrator();

        $user = User::query()->findOrFail($this->selectedUserId);
        $user->permissions()->delete();
        $this->loadMatrix();

        session()->flash('status', 'Se restauraron los permisos predeterminados del tipo de usuario.');
    }

    public function render()
    {
        $this->authorizeAdministrator();
        $selectedUser = $this->selectedUserId
            ? User::query()->with(['gerencia', 'tipoUsuario'])->find($this->selectedUserId)
            : null;
        $permissionScopes = [];

        foreach (AccessControl::MODULES as $module => $moduleLabel) {
            foreach (AccessControl::ACTIONS as $action => $actionLabel) {
                $permissionScopes[$module][$action] = $selectedUser !== null
                    && app(AccessControl::class)->isActionInScope($selectedUser, $module, $action);
            }
        }

        return view('livewire.usuarios.permissions', [
            'users' => User::query()->with('tipoUsuario')->orderBy('name')->get(),
            'modules' => AccessControl::MODULES,
            'actions' => AccessControl::ACTIONS,
            'permissionScopes' => $permissionScopes,
        ])->layout('layouts.app');
    }

    private function loadMatrix(): void
    {
        $user = $this->selectedUserId
            ? User::query()->with(['gerencia', 'tipoUsuario', 'permissions'])->find($this->selectedUserId)
            : null;

        $this->matrix = [];

        foreach (AccessControl::MODULES as $module => $moduleLabel) {
            foreach (AccessControl::ACTIONS as $action => $actionLabel) {
                $this->matrix[$module][$action] = $user?->canAccess($module, $action) ?? false;
            }
        }
    }

    private function validateMatrix(User $user): void
    {
        foreach (AccessControl::MODULES as $module => $moduleLabel) {
            foreach (AccessControl::ACTIONS as $action => $actionLabel) {
                $value = $this->matrix[$module][$action] ?? null;

                if (! is_bool($value)) {
                    throw ValidationException::withMessages([
                        "matrix.{$module}.{$action}" => 'Cada permiso debe tener un valor verdadero o falso.',
                    ]);
                }

                if ($value && ! app(AccessControl::class)->isActionInScope($user, $module, $action)) {
                    throw ValidationException::withMessages([
                        "matrix.{$module}.{$action}" => 'No puedes conceder acciones fuera del alcance de la gerencia o del tipo Consulta.',
                    ]);
                }
            }
        }
    }

    private function authorizeAdministrator(): void
    {
        abort_unless(auth()->user()?->isCentralAdmin(), 403);
    }
}
