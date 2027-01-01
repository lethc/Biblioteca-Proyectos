<?php

namespace App\Filament\Actions;

use App\Filament\Resources\Proyectos\Forms\RoadmapItemForm;
use App\Filament\Resources\Proyectos\Pages\VistaProyecto;
use App\Filament\Resources\Proyectos\ProyectoResource;
use App\Models\RoadmapItem;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Illuminate\Support\Facades\Auth;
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
                // Cambiar los datos o borrarla, solo desde su proyecto.
                EditAction::make()
                    ->color('gray')
                    ->visible(fn (Component $livewire) => $livewire instanceof VistaProyecto)
                    ->authorize(fn (RoadmapItem $record) => Auth::user()->can('update', $record))
                    ->modalHeading('Editar la tarea')
                    ->schema(fn (RoadmapItem $record) => RoadmapItemForm::schema($record->proyecto)),
                DeleteAction::make()
                    ->outlined()
                    ->visible(fn (Component $livewire) => $livewire instanceof VistaProyecto)
                    ->authorize(fn (RoadmapItem $record) => Auth::user()->can('delete', $record))
                    ->modalHeading(fn (RoadmapItem $record) => "¿Borrar «{$record->titulo}»?")
                    // Sin esto, Filament se iría a la lista de proyectos.
                    ->successRedirectUrl('')
                    ->successNotificationTitle('Tarea borrada')
                    ->modalDescription('Se borran también sus subtareas y su actividad. No se puede deshacer.')
                    ->cancelParentActions(),
                Action::make('hojaDeRuta')
                    ->label('Ver la hoja de ruta')
                    ->icon('heroicon-o-list-bullet')
                    ->color('gray')
                    ->hidden(fn (Component $livewire) => $livewire instanceof VistaProyecto)
                    ->url(fn (RoadmapItem $record) => ProyectoResource::hojaDeRuta($record->proyecto_id)),
            ]);
    }
}
