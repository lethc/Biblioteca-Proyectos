<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\Grupo;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Hash;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema

            ->components([

                Section::make('Información del practicante')

                    ->schema([

                        TextInput::make('name')

                            ->label('Nombre')

                            ->required()

                            ->maxLength(255),

                        TextInput::make('email')

                            ->label('Correo')

                            ->email()

                            ->required(),

                        TextInput::make('password')
                            ->label('Contraseña')
                            ->password()
                            ->afterStateHydrated(function ($component) {
                                $component->state('');
                            })
                            ->required(fn (string $operation) => $operation === 'create')
                            ->dehydrated(fn ($state) => filled($state))
                            ->dehydrateStateUsing(fn ($state) => Hash::make($state)),

                        Select::make('grupo_id')

                            ->label('Grupo')

                            ->options(
                                Grupo::pluck('nombre', 'id')
                            )

                            ->searchable()

                            ->preload()

                            ->nullable(),

                    ])

                    ->columns(2),

            ]);
    }
}
