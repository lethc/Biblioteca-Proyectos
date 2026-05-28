<?php

namespace App\Filament\Resources\Users\RelationManagers;

use App\Filament\Resources\Proyectos\ProyectoResource;

use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;

use Filament\Resources\RelationManagers\RelationManager;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ProyectosRelationManager extends RelationManager
{
    protected static string $relationship = 'proyectos';

    protected static ?string $relatedResource = ProyectoResource::class;

    protected static ?string $title = 'Proyectos';

    public function table(Table $table): Table
    {
        return $table

            ->columns([

                TextColumn::make('nombre')

                    ->label('Proyecto')

                    ->searchable()

                    ->sortable(),

                TextColumn::make('estado')

                    ->badge()

                    ->color(fn (string $state): string => match ($state) {

                        'pendiente' => 'gray',

                        'en_progreso' => 'warning',

                        'completado' => 'success',

                        default => 'gray',

                    }),

                TextColumn::make('fecha_inicio')

                    ->label('Inicio')

                    ->date(),

                TextColumn::make('fecha_fin')

                    ->label('Fin')

                    ->date(),

            ])

            ->headerActions([

                CreateAction::make(),

            ])

            ->recordActions([

                EditAction::make(),

                DeleteAction::make(),

            ]);
    }
}
