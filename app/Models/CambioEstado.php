<?php

namespace App\Models;

use App\Enums\Estado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CambioEstado extends Model
{
    protected $table = 'cambios_estado';

    protected $fillable = [
        'user_id',
        'estado',
        'fecha',
    ];

    protected function casts(): array
    {
        return [
            'estado' => Estado::class,
            'fecha' => 'date',
        ];
    }

    /**
     * Qué pasó, dicho con palabras: «Ana la pausó» o, si no se sabe quién, «Se pausó».
     */
    public function frase(?Estado $antes): string
    {
        $hecho = match ($this->estado) {
            Estado::Pendiente => $antes ? 'dejó pendiente' : 'creó',
            Estado::EnProgreso => match ($antes) {
                Estado::Pausado => 'retomó',
                Estado::Completado, Estado::Cancelado => 'reabrió',
                default => 'puso en marcha',
            },
            Estado::Pausado => 'pausó',
            Estado::Completado => 'completó',
            Estado::Cancelado => 'canceló',
        };

        return $this->usuario ? "{$this->usuario->name} la {$hecho}" : "Se {$hecho}";
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
