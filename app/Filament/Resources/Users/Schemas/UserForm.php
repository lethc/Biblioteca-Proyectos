<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\Grupo;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Hash;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(1)->inlineLabel()->components([
            TextInput::make('name')
                ->label('Nombre')
                ->required()
                ->maxLength(255),

            TextInput::make('email')
                ->label('Correo')
                ->helperText('Con él entra en la biblioteca.')
                ->email()
                ->required()
                ->maxLength(255)
                ->unique(ignoreRecord: true),

            TextInput::make('password')
                ->label('Contraseña')
                ->password()
                ->revealable()
                ->autocomplete('new-password')
                ->afterStateHydrated(fn (TextInput $component) => $component->state(''))
                ->required(fn (?User $record) => $record === null)
                ->dehydrated(fn (?string $state) => filled($state))
                ->helperText(fn (?User $record) => $record
                    ? 'Déjalo vacío para conservar la contraseña actual.'
                    : null)
                ->dehydrateStateUsing(fn (string $state) => Hash::make($state)),

            Select::make('grupo_id')
                ->label('Grupo')
                ->helperText('Verá como compañeros a los demás del grupo.')
                ->options(fn () => Grupo::orderBy('nombre')->pluck('nombre', 'id'))
                ->placeholder('Sin grupo por ahora')
                ->searchable()
                ->preload()
                // Después se cambia en su ficha.
                ->visible(fn (?User $record) => $record === null),

            TextInput::make('telefono')
                ->label('WhatsApp')
                ->tel()
                ->placeholder('+51987654321')
                ->maxLength(20),
        ]);
    }
}
