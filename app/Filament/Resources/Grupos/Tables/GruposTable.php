<?php

namespace App\Filament\Resources\Grupos\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;

use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\TextColumn;

use Filament\Tables\Table;

class GruposTable
{
    public static function configure(Table $table): Table
    {
        return $table

            ->columns([

                TextColumn::make('nombre')

                    ->label('Grupo')

                    ->searchable()

                    ->sortable(),

                TextColumn::make('descripcion')

                    ->label('Descripción')

                    ->limit(40),

                ColorColumn::make('color')

                    ->label('Color'),

                TextColumn::make('usuarios_count')

                    ->label('Practicantes')

                    ->counts('usuarios')

                    ->badge()

                    ->color('success'),

                TextColumn::make('created_at')

                    ->label('Creado')

                    ->date(),

            ])

            ->filters([
                //
            ])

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
