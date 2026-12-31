<?php

namespace App\Policies;

use App\Models\Pagina;
use App\Models\User;

/**
 * Las páginas siguen los permisos de su proyecto.
 */
class PaginaPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Pagina $pagina): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Pagina $pagina): bool
    {
        return $user->can('update', $pagina->proyecto);
    }

    public function delete(User $user, Pagina $pagina): bool
    {
        return $user->can('update', $pagina->proyecto);
    }
}
