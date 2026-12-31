<?php

namespace App\Filament\Columns;

use App\Models\RoadmapItem;
use Filament\Tables\Columns\TextColumn;

/**
 * La fecha de entrega de una tarea, con un aviso si ya pasó o está a punto.
 */
class EntregaColumn extends TextColumn
{
    public static function getDefaultName(): ?string
    {
        return 'fecha_fin';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label('Entrega')
            ->date('d/m/Y')
            ->placeholder('—')
            ->sortable()
            ->color(fn (RoadmapItem $record) => $record->estaAtrasada() ? 'danger' : null)
            ->description(fn (RoadmapItem $record) => $record->avisoEntrega());
    }
}
