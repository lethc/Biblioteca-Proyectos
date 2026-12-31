<?php

namespace App\Policies;

use App\Models\Grupo;
use App\Models\User;

/**
 * Los grupos solo los gestiona el administrador.
 */
class GrupoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('admin');
    }

    public function view(User $user, Grupo $grupo): bool
    {
        return $user->hasRole('admin');
    }

    public function create(User $user): bool
    {
        return $user->hasRole('admin');
    }

    public function update(User $user, Grupo $grupo): bool
    {
        return $user->hasRole('admin');
    }

    public function delete(User $user, Grupo $grupo): bool
    {
        return $user->hasRole('admin');
    }

    public function deleteAny(User $user): bool
    {
        return $user->hasRole('admin');
    }
}
