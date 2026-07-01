<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
        ];
    }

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

    public function checklistItems(): HasMany
    {
        return $this->hasMany(ChecklistItem::class)
            ->orderBy('orden');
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
