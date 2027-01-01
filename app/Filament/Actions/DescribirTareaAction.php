<?php

namespace App\Filament\Actions;

use App\Filament\Resources\Proyectos\Forms\RoadmapItemForm;
use App\Models\RoadmapItem;
use Filament\Actions\Action;
use Illuminate\Support\Facades\Auth;

/**
 * Escribir la descripción de una tarea sin abrir el resto de sus datos.
 */
class DescribirTareaAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'describir';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(fn (RoadmapItem $record) => $record->tieneDescripcion() ? 'Cambiar' : 'Añadir una descripción')
            ->link()
            ->modalHeading('Descripción de la tarea')
            ->modalSubmitActionLabel('Guardar')
            ->visible(fn (RoadmapItem $record) => Auth::user()->can('update', $record))
            ->schema([RoadmapItemForm::descripcion()->hiddenLabel()])
            ->fillForm(fn (RoadmapItem $record) => $record->only('descripcion'))
            ->action(fn (RoadmapItem $record, array $data) => $record->update($data));
    }
}
