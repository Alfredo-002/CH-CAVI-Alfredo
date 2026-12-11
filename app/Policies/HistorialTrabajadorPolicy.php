<?php

namespace App\Policies;

use App\Models\HistorialTrabajador;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class HistorialTrabajadorPolicy extends ResourcePolicy
{
    protected const MODULE = 'historial_laboral';

    public function registerSeparation(User $user, Model|string|null $subject = null): bool
    {
        if (is_string($subject) && $subject !== HistorialTrabajador::class) {
            return false;
        }

        if ($subject instanceof Model && ! ($subject instanceof HistorialTrabajador)) {
            return false;
        }

        $user->loadMissing(['gerencia', 'tipoUsuario']);

        return $user->gerencia?->nombre === 'Nóminas'
            && $user->tipoUsuario?->nombre === User::TIPO_ADMINISTRADOR
            && $user->canAccess('trabajadores', 'view')
            && $user->canAccess('historial_laboral', 'view');
    }

    public function update(User $user, Model $model): bool
    {
        return false;
    }

    public function delete(User $user, Model $model): bool
    {
        return false;
    }
}
