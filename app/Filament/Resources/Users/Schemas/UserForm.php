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

                Section::make('Información personal del Practicante')

                    ->schema([

                        TextInput::make('name')
                            ->prefixIcon('heroicon-o-user')
                            ->label('Nombre')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('email')
                            ->prefixIcon('heroicon-o-envelope')
                            ->label('Correo')
                            ->email()
                            ->required(),

                        TextInput::make('telefono')
                            ->prefixIcon('heroicon-o-phone')
                            ->label('WhatsApp')
                            ->tel()
                            ->placeholder('+51987654321')
                            ->maxLength(20),

                        Select::make('grupo_id')
                            ->prefixIcon('heroicon-o-user-group')
                            ->label('Grupo')
                            ->options(
                                Grupo::pluck('nombre', 'id')
                            )
                            ->searchable()
                            ->preload()
                            // ->columnSpanFull()
                            ->nullable(),
                    ])

                    ->columns(2),

                Section::make('Seguridad')
                    ->description('Solo completar este campo si se desea cambiar la contraseña.')
                    ->schema([
                        TextInput::make('password')
                            ->prefixIcon('heroicon-o-lock-closed')
                            ->label('Contraseña')
                            ->password()
                            ->afterStateHydrated(function ($component) {
                                $component->state('');
                            })
                            ->required(fn (string $operation) => $operation === 'create')
                            ->dehydrated(fn ($state) => filled($state))
                            ->helperText('Déjalo vacío para conservar la contraseña actual.')
                            ->dehydrateStateUsing(fn ($state) => Hash::make($state)),

                    ]),

            ]);
    }
}
