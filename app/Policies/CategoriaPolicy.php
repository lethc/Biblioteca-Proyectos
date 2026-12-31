<?php

namespace App\Policies;

use App\Models\Categoria;
use App\Models\User;

/**
 * Todos eligen categoría para sus proyectos, pero solo el administrador cambia la lista.
 */
class CategoriaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('admin');
    }

    public function view(User $user, Categoria $categoria): bool
    {
        return $user->hasRole('admin');
    }

    public function create(User $user): bool
    {
        return $user->hasRole('admin');
    }

    public function update(User $user, Categoria $categoria): bool
    {
        return $user->hasRole('admin');
    }

    public function delete(User $user, Categoria $categoria): bool
    {
        return $user->hasRole('admin');
    }

    public function deleteAny(User $user): bool
    {
        return $user->hasRole('admin');
    }
}
