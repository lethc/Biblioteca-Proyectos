<?php

namespace App\Filament\Resources\Users\Tables;

use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table

            ->columns([

                TextColumn::make('name')

                    ->label('Practicante')

                    ->searchable()

                    ->sortable(),

                TextColumn::make('email')

                    ->label('Correo')

                    ->searchable(),

                TextColumn::make('grupo.nombre')

                    ->label('Grupo')

                    ->badge()

                    ->color('warning'),

                TextColumn::make('proyectos_count')

                    ->label('Proyectos')

                    ->counts('proyectos')

                    ->badge()

                    ->color('success'),

                TextColumn::make('created_at')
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
            ->recordUrl(fn ($record) => route(
                'filament.admin.resources.practicantes.view',
                ['record' => $record],
            ))
            ->recordActions([

                Action::make('ver')
                    ->label('Ver')
                    ->icon('heroicon-o-eye')
                    ->url(
                        fn ($record) => route(
                            'filament.admin.resources.practicantes.view',
                            ['record' => $record]
                        )
                    ),

                EditAction::make(),

            ])

            ->toolbarActions([

                BulkActionGroup::make([

                    DeleteBulkAction::make(),

                ]),

            ]);
    }
}
