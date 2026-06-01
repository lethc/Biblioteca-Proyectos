<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoadmapItem extends Model
{
    protected $table = 'roadmap_items';

    protected $fillable = [
        'proyecto_id',
        'responsable_id',
        'titulo',
        'descripcion',
        'estado',
        'progreso',
        'fecha_inicio',
        'fecha_fin',
        'prioridad',
    ];

    public function proyecto(): BelongsTo
    {
        return $this->belongsTo(Proyecto::class);
    }

    public function responsable(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'responsable_id'
        );
    }

    protected static function booted(): void
    {
        static::creating(function (RoadmapItem $item) {

            $proyecto = $item->proyecto;

            if (
                $proyecto &&
                $proyecto->isIndividual() &&
                empty($item->responsable_id)
            ) {
                $item->responsable_id =
                    $proyecto->user_id;
            }
        });
    }
}
