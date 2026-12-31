<?php

namespace App\Policies;

use App\Models\RoadmapItem;
use App\Models\User;

/**
 * Las tareas siguen los permisos de su proyecto.
 */
class RoadmapItemPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, RoadmapItem $tarea): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, RoadmapItem $tarea): bool
    {
        return $user->can('update', $tarea->proyecto);
    }

    public function delete(User $user, RoadmapItem $tarea): bool
    {
        return $user->can('update', $tarea->proyecto);
    }
}
