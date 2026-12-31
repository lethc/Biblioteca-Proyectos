<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\Seguimiento;
use App\Filament\Resources\Proyectos\ProyectoResource;
use App\Models\RoadmapItem;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * Las tareas abiertas de todos, primero las que antes se entregan.
 */
class TareasPendientes extends TableWidget
{
    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return Auth::user()?->hasRole('admin') ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel('tarea')
            ->pluralModelLabel('tareas')
            ->query(
                fn (): Builder => RoadmapItem::query()
                    ->abiertas()
                    ->with(['proyecto', 'responsable'])
                    ->orderByRaw('fecha_fin is null')
                    ->orderBy('fecha_fin')
                    ->limit(10)
            )
            ->heading('Tareas pendientes')
            ->paginated(false)
            ->columns([
                TextColumn::make('titulo')
                    ->label('Tarea')
                    ->description(fn (RoadmapItem $record) => $record->proyecto->nombre)
                    ->wrap(),

                TextColumn::make('responsable.name')
                    ->label('Responsable')
                    ->placeholder('Sin asignar'),

                TextColumn::make('estado')
                    ->badge(),

                TextColumn::make('fecha_fin')
                    ->label('Entrega')
                    ->date('d/m/Y')
                    ->placeholder('—')
                    ->color(fn (RoadmapItem $record) => $record->estaAtrasada() ? 'danger' : null)
                    ->description(fn (RoadmapItem $record) => $record->estaAtrasada() ? 'Atrasada' : null),
            ])
            ->recordUrl(fn (RoadmapItem $record) => ProyectoResource::getUrl('roadmap', ['record' => $record->proyecto_id]))
            ->headerActions([
                Action::make('todas')
                    ->label('Ver el seguimiento')
                    ->link()
                    ->url(Seguimiento::getUrl()),
            ])
            ->emptyStateHeading('No hay tareas pendientes');
    }
}
