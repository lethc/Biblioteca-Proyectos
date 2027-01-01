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
     * Cada quien ve su perfil, el de su grupo y el de la gente de sus proyectos.
     */
    public function view(User $user, User $model): bool
    {
        return $user->hasRole('admin')
            || $user->is($model)
            || User::whereKey($model->id)->companerosDe($user)->exists();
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
