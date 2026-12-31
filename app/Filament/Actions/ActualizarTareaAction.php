<?php

namespace App\Filament\Actions;

use App\Filament\Resources\Proyectos\Forms\RoadmapItemForm;
use App\Models\RoadmapItem;
use Filament\Actions\Action;
use Illuminate\Support\Facades\Auth;

/**
 * Cambiar el estado, el progreso y las fechas reales de una tarea.
 */
class ActualizarTareaAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'actualizar';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label('Actualizar')
            ->icon('heroicon-o-pencil-square')
            ->color('primary')
            ->modalHeading('Actualizar la tarea')
            ->modalSubmitActionLabel('Guardar')
            ->visible(fn (RoadmapItem $record) => self::puede($record))
            ->schema(RoadmapItemForm::seguimiento())
            ->fillForm(fn (RoadmapItem $record) => $record->only(['estado', 'progreso', 'inicio_real', 'fin_real']))
            ->action(fn (RoadmapItem $record, array $data) => $record->update($data));
    }

    /**
     * El equipo del proyecto, y quien tiene la tarea aunque ya no esté en él.
     */
    public static function puede(RoadmapItem $tarea): bool
    {
        return $tarea->responsable_id === Auth::id() || Auth::user()->can('update', $tarea);
    }
}
