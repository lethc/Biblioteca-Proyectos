<?php

namespace App\Filament\Resources\Grupos\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class GruposTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('nombre')
            ->columns([
                TextColumn::make('nombre')
                    ->label('Grupo')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('descripcion')
                    ->label('Descripción')
                    ->placeholder('—')
                    ->limit(40),

                ColorColumn::make('color')
                    ->label('Color'),

                TextColumn::make('usuarios_count')
                    ->label('Miembros')
                    ->counts('usuarios')
                    ->badge()
                    ->color('success'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
