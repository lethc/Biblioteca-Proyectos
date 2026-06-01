<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Proyecto extends Model
{
    protected $table = 'proyectos';

    protected $fillable = [
        'user_id',
        'tipo',
        'nombre',
        'descripcion',
        'objetivo',
        'estado',
        'fecha_inicio',
        'fecha_fin',
        'repositorio_url',
    ];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function tecnologias(): BelongsToMany
    {
        return $this->belongsToMany(Tecnologia::class);
    }

    public function roadmapItems(): HasMany
    {
        return $this->hasMany(RoadmapItem::class);
    }

    public function isIndividual(): bool
    {
        return $this->tipo === 'individual';
    }

    public function isGrupal(): bool
    {
        return $this->tipo === 'grupal';
    }

    protected $attributes = [
        'tipo' => 'individual',
    ];

}
