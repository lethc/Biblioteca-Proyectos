<?php

namespace App\Filament\Resources\Proyectos\Tables;

use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ProyectosTable
{
    public static function configure(Table $table): Table
    {
        return $table

            ->columns([

                TextColumn::make('nombre')
                    ->label('Proyecto')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('usuario.name')
                    ->label('Practicante')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('estado')
                    ->badge()
                    ->colors([
                        'gray' => 'pendiente',
                        'warning' => 'en_progreso',
                        'success' => 'completado',
                    ]),

                TextColumn::make('fecha_inicio')
                    ->label('Inicio')
                    ->date(),

                TextColumn::make('fecha_fin')
                    ->label('Fin')
                    ->date(),

                TextColumn::make('created_at')
                    ->label('Creado')
                    ->dateTime(),

            ])

            ->filters([
                //
            ])

            ->recordActions([

                Action::make('gantt')

                    ->label('Gantt')

                    ->icon('heroicon-o-calendar-days')

                    ->color('success')

                    ->url(fn ($record) => route(
                        'filament.admin.resources.proyectos.gantt',
                        $record
                    )),

                EditAction::make(),
            ])

            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
