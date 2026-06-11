<?php

namespace App\Filament\Resources\Practicantes\Tables;

use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PracticantesTable
{
    public static function configure(Table $table): Table
    {
        return $table

            ->columns([

                Tables\Columns\TextColumn::make('name')
                    ->label('Nombre')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('email')
                    ->label('Correo')
                    ->searchable(),

                Tables\Columns\TextColumn::make('grupo.nombre')
                    ->label('Grupo')
                    ->badge(),

                Tables\Columns\TextColumn::make('proyectos_count')
                    ->counts('proyectos')
                    ->label('Proyectos')
                    ->badge(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Creado')
                    ->since()
                    ->tooltip(
                        fn ($record) => $record->created_at->format('d/m/Y H:i')
                    ),

            ])
            ->filters([

                SelectFilter::make('grupo')
                    ->label('Grupo')
                    ->relationship('grupo', 'nombre'),

            ])

            ->recordActions([

                ViewAction::make(),

                /* EditAction::make(), */

            ]);
    }
}
