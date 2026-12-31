<?php

namespace App\Filament\Resources\Proyectos\Tables;

use App\Filament\Resources\Proyectos\ProyectoResource;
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
                    ->label('Responsable')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('miembros_count')
                    ->label('Equipo')
                    ->counts('miembros')
                    ->badge(),

                TextColumn::make('estado')
                    ->badge(),

                TextColumn::make('fecha_inicio')
                    ->label('Inicio')
                    ->date('d/m/y'),

                TextColumn::make('fecha_fin')
                    ->label('Fin')
                    ->date('d/m/y'),

                TextColumn::make('created_at')
                    ->label('Creado')
                    ->since()
                    ->tooltip(
                        fn ($record) => $record->created_at->format('d/m/Y H:i')
                    ),

            ])

            ->filters([
                //
            ])
            ->recordUrl(
                fn ($record) => ProyectoResource::getUrl(
                    'vista',
                    ['record' => $record]
                )
            )
            ->recordActions([

                EditAction::make(),

            ])

            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
