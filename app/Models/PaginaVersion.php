<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaginaVersion extends Model
{
    protected $table = 'pagina_versiones';

    protected $fillable = [
        'user_id',
        'titulo',
        'contenido',
    ];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Cuándo se guardó, en la hora local.
     */
    public function momento(): string
    {
        return $this->fechaLocal()->format('d/m/Y H:i');
    }

    public function fechaLocal(): CarbonInterface
    {
        return $this->created_at->copy()->timezone(config('app.zona_horaria'));
    }
}
