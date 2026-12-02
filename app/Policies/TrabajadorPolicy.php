<?php

namespace App\Policies;

use App\Models\User;

class TrabajadorPolicy extends ResourcePolicy
{
    protected const MODULE = 'trabajadores';

    public function view(User $user, \Illuminate\Database\Eloquent\Model $model): bool
    {
        return parent::view($user, $model)
            || (
                $user->gerencia?->nombre === 'Psicología'
                && $user->canAccess('psicologias', 'view')
            );
    }
}
