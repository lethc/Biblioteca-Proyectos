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

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
