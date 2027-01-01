<?php

namespace App\Models;

use App\Models\Concerns\TieneColor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Grupo extends Model
{
    use TieneColor;

    protected $fillable = [
        'nombre',
        'descripcion',
        'color',
    ];

    public function usuarios(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * Deja en el grupo solo a estas personas. Quien sale se queda sin grupo.
     *
     * @param  array<int|string>  $ids
     */
    public function cambiarMiembros(array $ids): void
    {
        $this->usuarios()->whereKeyNot($ids)->update(['grupo_id' => null]);

        User::whereKey($ids)->update(['grupo_id' => $this->id]);
    }

    public function avisoAlEliminar(): string
    {
        $miembros = $this->usuarios()->orderBy('name')->pluck('name');

        return match ($miembros->count()) {
            0 => 'No tiene miembros. No se puede deshacer.',
            1 => "{$miembros[0]} se quedará sin grupo. Su cuenta y sus proyectos se conservan. No se puede deshacer.",
            default => $miembros->join(', ', ' y ').' se quedarán sin grupo. Sus cuentas y sus proyectos se conservan. No se puede deshacer.',
        };
    }
}
