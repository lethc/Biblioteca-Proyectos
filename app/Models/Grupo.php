<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Grupo extends Model
{
    /** Para que cada grupo nuevo se distinga de los que ya hay. */
    private const COLORES = ['#0ea5e9', '#a855f7', '#f59e0b', '#22c55e', '#ef4444', '#ec4899', '#6366f1', '#84cc16'];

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

    public static function colorLibre(): string
    {
        $usados = self::pluck('color')->map(fn (string $color) => strtolower($color))->countBy();

        return collect(self::COLORES)->sortBy(fn (string $color) => $usados[$color] ?? 0)->first();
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
