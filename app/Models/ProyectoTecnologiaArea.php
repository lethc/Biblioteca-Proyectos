<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProyectoTecnologiaArea extends Model
{
    protected $table = 'proyecto_tecnologia_area';

    protected $fillable = [
        'proyecto_id',
        'tecnologia_id',
        'area',
    ];

    public function proyecto(): BelongsTo
    {
        return $this->belongsTo(Proyecto::class);
    }

    public function tecnologia(): BelongsTo
    {
        return $this->belongsTo(Tecnologia::class);
    }
}
