<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

/**
 * Una página de la documentación de un proyecto, en Markdown.
 * El README es una página más, siempre la primera.
 */
class Pagina extends Model
{
    use SoftDeletes;

    protected $table = 'paginas';

    protected $fillable = [
        'es_readme',
        'titulo',
        'contenido',
        'orden',
    ];

    protected function casts(): array
    {
        return [
            'es_readme' => 'boolean',
            'orden' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Pagina $pagina) {
            if (! $pagina->es_readme) {
                $pagina->orden = $pagina->ultimaPosicion() + 1;
            }
        });

        static::saved(function (Pagina $pagina) {
            if ($pagina->wasRecentlyCreated || $pagina->wasChanged(['titulo', 'contenido'])) {
                $pagina->versiones()->create([
                    'user_id' => Auth::id(),
                    'titulo' => $pagina->titulo,
                    'contenido' => $pagina->contenido,
                ]);
            }
        });

        static::restoring(function (Pagina $pagina) {
            $pagina->orden = $pagina->ultimaPosicion() + 1;
        });
    }

    public function proyecto(): BelongsTo
    {
        return $this->belongsTo(Proyecto::class);
    }

    public function versiones(): HasMany
    {
        return $this->hasMany(PaginaVersion::class)->latest('id');
    }

    public function ultimaVersion(): HasOne
    {
        return $this->hasOne(PaginaVersion::class)->latestOfMany();
    }

    /**
     * Cambia el sitio con la página anterior (-1) o la siguiente (1).
     */
    public function mover(int $direccion): void
    {
        $vecinas = $this->proyecto->paginas()->where('es_readme', false)->get()->values();
        $posicion = $vecinas->search(fn (Pagina $pagina) => $pagina->is($this));
        $destino = $posicion + $direccion;

        if ($posicion === false || ! $vecinas->has($destino)) {
            return;
        }

        $vecinas->splice($posicion, 1);
        $vecinas->splice($destino, 0, [$this]);
        $vecinas->values()->each(fn (Pagina $pagina, int $i) => $pagina->update(['orden' => $i + 1]));
    }

    private function ultimaPosicion(): int
    {
        return (int) static::where('proyecto_id', $this->proyecto_id)->max('orden');
    }
}
