<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

abstract class ResourcePolicy
{
    protected const MODULE = '';

    public function viewAny(User $user): bool
    {
        return $user->canAccess(static::MODULE, 'view');
    }

    public function view(User $user, Model $model): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->canAccess(static::MODULE, 'create');
    }

    public function update(User $user, Model $model): bool
    {
        return $user->canAccess(static::MODULE, 'update');
    }

    public function delete(User $user, Model $model): bool
    {
        return $user->canAccess(static::MODULE, 'delete');
    }
}
