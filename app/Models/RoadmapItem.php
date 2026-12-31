<?php

namespace App\Models;

use App\Enums\Estado;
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
        'inicio_real',
        'fin_real',
        'prioridad',
    ];

    protected $attributes = [
        'estado' => 'pendiente',
        'progreso' => 0,
        'prioridad' => 'media',
    ];

    protected function casts(): array
    {
        return [
            'estado' => Estado::class,
            'progreso' => 'integer',
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
            'inicio_real' => 'date',
            'fin_real' => 'date',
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

    /**
     * El día de hoy donde trabaja el equipo: el servidor va en UTC
     * y por la tarde ya estaría en el día siguiente.
     */
    public static function hoy(): string
    {
        return now(config('app.zona_horaria'))->toDateString();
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

        static::saving(fn (RoadmapItem $item) => $item->ajustarSeguimiento());
    }

    /**
     * Mantiene de acuerdo el estado, el progreso y las fechas reales,
     * se cambien desde donde se cambien.
     */
    protected function ajustarSeguimiento(): void
    {
        if ($this->isDirty('progreso')) {
            if ($this->progreso >= 100 && in_array($this->estado, [Estado::Pendiente, Estado::EnProgreso], true)) {
                $this->estado = Estado::Completado;
            } elseif ($this->progreso > 0 && $this->estado === Estado::Pendiente) {
                $this->estado = Estado::EnProgreso;
            }
        }

        // Solo al cambiar de estado: editar el título de una tarea antigua no le pone fechas.
        if ($this->isDirty('estado')) {
            if ($this->estado === Estado::EnProgreso) {
                $this->inicio_real ??= self::hoy();
            }

            if ($this->estado === Estado::Completado) {
                $this->fin_real ??= self::hoy();
            }
        }

        if ($this->estado === Estado::Pendiente) {
            $this->progreso = 0;
            $this->inicio_real = null;
        }

        if ($this->estado === Estado::Completado) {
            $this->progreso = 100;
        } else {
            $this->fin_real = null;
        }
    }
}
