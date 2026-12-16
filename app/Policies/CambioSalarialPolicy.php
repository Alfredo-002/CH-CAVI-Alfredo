<?php

namespace App\Policies;

use App\Models\CambioSalarial;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class CambioSalarialPolicy
{
    public function viewAny(User $user): bool
    {
        $user->loadMissing(['gerencia', 'tipoUsuario']);

        return $user->gerencia?->nombre === 'Nóminas'
            && in_array($user->tipoUsuario?->nombre, [
                User::TIPO_ADMINISTRADOR,
                User::TIPO_CONSULTA,
            ], true)
            && $user->canAccess('trabajadores', 'view')
            && $user->canAccess('historial_laboral', 'view');
    }

    public function view(User $user, Model $model): bool
    {
        return $model instanceof CambioSalarial
            && $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        $user->loadMissing(['gerencia', 'tipoUsuario']);

        return $user->gerencia?->nombre === 'Nóminas'
            && $user->tipoUsuario?->nombre === User::TIPO_ADMINISTRADOR
            && $this->viewAny($user);
    }
}
