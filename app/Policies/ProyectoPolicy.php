<?php

namespace App\Policies;

use App\Models\Proyecto;
use App\Models\User;

/**
 * Es una biblioteca: todos leen, editan quienes participan
 * y solo el administrador borra.
 */
class ProyectoPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Proyecto $proyecto): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Proyecto $proyecto): bool
    {
        return $user->hasRole('admin') || $proyecto->participa($user);
    }

    /**
     * Cambiar el responsable o los miembros.
     */
    public function gestionarEquipo(User $user, Proyecto $proyecto): bool
    {
        return $user->hasRole('admin') || $proyecto->user_id === $user->id;
    }

    public function delete(User $user, Proyecto $proyecto): bool
    {
        return $user->hasRole('admin');
    }

    public function deleteAny(User $user): bool
    {
        return $user->hasRole('admin');
    }
}
