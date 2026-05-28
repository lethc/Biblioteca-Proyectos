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
}
