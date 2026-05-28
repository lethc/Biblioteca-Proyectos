<?php

namespace App\Filament\Resources\Grupos\RelationManagers;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;

use Filament\Schemas\Components\Section;
use Filament\Forms\Components\TextInput;

use Filament\Resources\RelationManagers\RelationManager;

use Filament\Schemas\Schema;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

use Illuminate\Support\Facades\Hash;

class UsuariosRelationManager extends RelationManager
{
    protected static string $relationship = 'usuarios';

    protected static ?string $title = 'Practicantes';

    public function form(Schema $schema): Schema
    {
        return $schema

            ->components([

                Section::make('Información del practicante')

                    ->schema([

                        TextInput::make('name')

                            ->label('Nombre')

                            ->required(),

                        TextInput::make('email')

                            ->label('Correo')

                            ->email()

                            ->required(),

                        TextInput::make('password')

                            ->label('Contraseña')

                            ->password()

                            ->required()

                            ->dehydrateStateUsing(
                                fn ($state) => Hash::make($state)
                            ),

                    ])

                    ->columns(2),

            ]);
    }

    public function table(Table $table): Table
    {
        return $table

            ->recordTitleAttribute('name')

            ->columns([

                TextColumn::make('name')

                    ->label('Practicante')

                    ->searchable()

                    ->sortable(),

                TextColumn::make('email')

                    ->label('Correo')

                    ->searchable(),

                TextColumn::make('created_at')

                    ->label('Registrado')

                    ->date(),

            ])

            ->filters([
                //
            ])

            ->headerActions([

                CreateAction::make(),

            ])

            ->recordActions([

                EditAction::make(),

                DeleteAction::make(),

            ])

            ->toolbarActions([

                BulkActionGroup::make([

                    DeleteBulkAction::make(),

                ]),

            ]);
    }
}
