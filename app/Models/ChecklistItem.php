<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChecklistItem extends Model
{
    protected $fillable = [
        'roadmap_item_id',
        'titulo',
        'completado',
        'orden',
    ];

    protected function casts(): array
    {
        return [
            'completado' => 'boolean',
        ];
    }

    public function roadmapItem(): BelongsTo
    {
        return $this->belongsTo(RoadmapItem::class);
    }
}
