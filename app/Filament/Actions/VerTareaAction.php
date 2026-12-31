<?php

namespace App\Filament\Actions;

use App\Filament\Resources\Proyectos\Pages\RoadmapProyecto;
use App\Filament\Resources\Proyectos\ProyectoResource;
use App\Models\RoadmapItem;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Livewire\Component;

/**
 * El detalle de una tarea, sin salir de la lista donde se está mirando.
 */
class VerTareaAction extends ViewAction
{
    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->slideOver()
            // Dentro va el formulario de las subtareas, y un formulario no puede contener otro.
            ->formWrapper(false)
            ->modalWidth('3xl')
            ->modalHeading(fn (RoadmapItem $record) => $record->titulo)
            ->modalDescription(fn (RoadmapItem $record) => $record->proyecto->nombre)
            ->modalContent(fn (RoadmapItem $record) => view('filament.roadmap.detalle-tarea', ['tarea' => $record]))
            ->extraModalFooterActions([
                ActualizarTareaAction::make(),
                CompletarTareaAction::make(),
                Action::make('hojaDeRuta')
                    ->label('Ver la hoja de ruta')
                    ->icon('heroicon-o-list-bullet')
                    ->color('gray')
                    ->hidden(fn (Component $livewire) => $livewire instanceof RoadmapProyecto)
                    ->url(fn (RoadmapItem $record) => ProyectoResource::getUrl('roadmap', ['record' => $record->proyecto_id])),
            ]);
    }
}
