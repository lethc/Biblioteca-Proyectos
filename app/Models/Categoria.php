<?php

namespace App\Models;

use App\Models\Concerns\TieneColor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Categoria extends Model
{
    use TieneColor;

    protected $table = 'categorias';

    protected $fillable = [
        'nombre',
        'descripcion',
        'color',
    ];

    public function proyectos(): HasMany
    {
        return $this->hasMany(Proyecto::class);
    }

    /**
     * Por orden alfabético, sin que una tilde mande el nombre al final.
     *
     * @param  ?Builder<self>  $query
     * @return Collection<int, self>
     */
    public static function porNombre(?Builder $query = null): Collection
    {
        return ($query ?? self::query())->get()
            ->sortBy(fn (self $categoria) => Str::lower(Str::ascii($categoria->nombre)))
            ->values();
    }

    /**
     * Sus proyectos pasan a la otra categoría, o se quedan sin ninguna.
     */
    public function eliminar(?self $destino = null): void
    {
        DB::transaction(function () use ($destino) {
            // Cambiar de categoría no es trabajar en el proyecto: no cuenta como lo último tocado.
            Proyecto::withoutTimestamps(fn () => $this->proyectos()->update(['categoria_id' => $destino?->id]));
            $this->delete();
        });
    }
}
