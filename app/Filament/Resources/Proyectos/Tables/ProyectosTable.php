<?php

namespace App\Filament\Resources\Proyectos\Tables;

use App\Filament\Resources\Proyectos\ProyectoResource;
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

                TextColumn::make('tipo')
                    ->label('Tipo')
                    ->badge()
                    ->colors([
                        'primary' => 'individual',
                        'warning' => 'grupal',
                    ]),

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

                EditAction::make(),

                Action::make('vista')

                    ->label('Vista')

                    ->icon('heroicon-o-book-open')

                    ->color('success')

                    ->url(fn ($record) => ProyectoResource::getUrl('vista', [
                        'record' => $record,
                    ])
                    ),

                Action::make('gantt')

                    ->label('Gantt')

                    ->icon('heroicon-o-chart-bar')

                    ->color('warning')

                    ->url(fn ($record) => ProyectoResource::getUrl('gantt', [
                        'record' => $record,
                    ])
                    ),

            ])

            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
