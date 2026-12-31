<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Grupo extends Model
{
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
}
