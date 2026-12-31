<?php

namespace App\Filament\Widgets;

use App\Filament\Actions\VerTareaAction;
use App\Filament\Columns\EntregaColumn;
use App\Filament\Pages\Seguimiento;
use App\Models\RoadmapItem;
use App\Support\ListaVacia;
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
        return ListaVacia::en($table
            ->modelLabel('tarea')
            ->pluralModelLabel('tareas')
            ->query(
                fn (): Builder => RoadmapItem::query()
                    ->abiertas()
                    ->with(['proyecto', 'responsable'])
                    ->porUrgencia()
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

                EntregaColumn::make()
                    ->sortable(false),
            ])
            ->recordAction('view')
            ->recordActions([VerTareaAction::make()])
            ->headerActions([
                Action::make('todas')
                    ->label('Ver el seguimiento')
                    ->link()
                    ->url(Seguimiento::getUrl()),
            ]),
            icono: 'heroicon-o-check-circle',
            titulo: 'No hay tareas pendientes',
        );
    }
}
