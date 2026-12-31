<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Cada quien ve su perfil y el de los compañeros de su grupo.
     */
    public function view(User $user, User $model): bool
    {
        return $user->hasRole('admin')
            || $user->is($model)
            || (filled($user->grupo_id) && $user->grupo_id === $model->grupo_id);
    }

    public function create(User $user): bool
    {
        return $user->hasRole('admin');
    }

    public function update(User $user, User $model): bool
    {
        return $user->hasRole('admin');
    }

    /**
     * Un administrador no puede borrarse a sí mismo desde el panel.
     */
    public function delete(User $user, User $model): bool
    {
        return $user->hasRole('admin') && ! $user->is($model);
    }

    public function deleteAny(User $user): bool
    {
        return $user->hasRole('admin');
    }
}
