<?php

namespace App\Filament\Resources\Grupos\Schemas;

use Filament\Forms\Components\ColorPicker;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class GrupoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema

            ->components([

                Section::make('Información del grupo')

                    ->schema([

                        TextInput::make('nombre')

                            ->label('Nombre del grupo')

                            ->required()

                            ->maxLength(255),

                        Textarea::make('descripcion')

                            ->label('Descripción')

                            ->rows(4)

                            ->columnSpanFull(),

                        ColorPicker::make('color')

                            ->label('Color del grupo')

                            ->default('#f59e0b'),

                    ])

                    ->columns(2),

            ]);
    }
}
