<?php

namespace App\Policies;

use App\Models\Vacacion;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class VacacionPolicy extends ResourcePolicy
{
    protected const MODULE = 'vacaciones';

    public function update(User $user, Model $model): bool
    {
        return ! ($model instanceof Vacacion && $model->esHistorica())
            && parent::update($user, $model);
    }

    public function delete(User $user, Model $model): bool
    {
        return ! ($model instanceof Vacacion && $model->esHistorica())
            && parent::delete($user, $model);
    }
}
