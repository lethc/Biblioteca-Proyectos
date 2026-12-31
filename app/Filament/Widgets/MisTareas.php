<?php

namespace App\Filament\Widgets;

use App\Filament\Actions\ActualizarTareaAction;
use App\Filament\Actions\CompletarTareaAction;
use App\Filament\Actions\VerTareaAction;
use App\Filament\Columns\EntregaColumn;
use App\Models\RoadmapItem;
use App\Support\ListaVacia;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class MisTareas extends TableWidget
{
    public function table(Table $table): Table
    {
        return ListaVacia::en($table
            ->modelLabel('tarea')
            ->pluralModelLabel('tareas')
            ->query(RoadmapItem::query()->with('proyecto')->where('responsable_id', Auth::id()))
            ->defaultSort(fn (Builder $query) => $query->porUrgencia())

            ->heading('Mis tareas')

            ->columns([

                TextColumn::make('titulo')
                    ->label('Tarea')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('proyecto.nombre')
                    ->label('Proyecto')
                    ->searchable(),

                TextColumn::make('estado')
                    ->badge(),

                TextColumn::make('progreso')
                    ->suffix('%')
                    ->sortable(),

                EntregaColumn::make(),

            ])
            ->recordAction('view')
            ->recordActions([
                VerTareaAction::make(),
                ActualizarTareaAction::make(),
                CompletarTareaAction::make(),
            ]),
            icono: 'heroicon-o-clipboard-document-check',
            titulo: 'No tienes tareas',
            descripcion: 'Aquí saldrán las que crees o te asignen, primero las más urgentes.',
        );
    }

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return ! Auth::user()?->hasRole('admin');
    }
}
