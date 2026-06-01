<?php

namespace App\Filament\Resources\Proyectos\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;

class ProyectoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([

                /*
                 |--------------------------------------------------------------------------
                 | Tipo de proyecto
                 |--------------------------------------------------------------------------
                 */
                Hidden::make('tipo')
                    ->default('individual')
                    ->dehydrated(
                        fn () => ! Auth::user()?->hasRole('admin')
                    ),

                Section::make('Tipo de proyecto')
                    ->schema([
                        Radio::make('tipo')
                            ->options([
                                'individual' => 'Individual',
                                'grupal' => 'Grupal',
                            ])
                            ->default('individual')
                            ->inline()
                            ->live(),
                    ])
                    ->visible(
                        fn () => Auth::user()?->hasRole('admin')
                    ),

                /*
                 |--------------------------------------------------------------------------
                 | Información del proyecto
                 |--------------------------------------------------------------------------
                 */

                Section::make('Información del proyecto')
                    ->schema([

                        TextInput::make('nombre')
                            ->label('Nombre del proyecto')
                            ->required()
                            ->maxLength(255),

                        Textarea::make('descripcion')
                            ->label('Descripción corta')
                            ->rows(3),

                        RichEditor::make('objetivo')
                            ->label('Objetivo del proyecto')
                            ->columnSpanFull(),

                    ]),

                /*
                 |--------------------------------------------------------------------------
                 | Responsable y tecnologías
                 |--------------------------------------------------------------------------
                 */

                Section::make('Responsable y tecnologías')
                    ->schema([

                        Select::make('user_id')
                            ->label('Practicante')
                            ->relationship('usuario', 'name')
                            ->searchable()
                            ->preload()

                            ->visible(
                                fn (Get $get): bool => Auth::user()?->hasRole('admin')
                                    && $get('tipo') === 'grupal'
                            )

                            ->required(
                                fn (Get $get): bool => Auth::user()?->hasRole('admin')
                                    && $get('tipo') === 'grupal'
                            ),

                        Select::make('tecnologias')
                            ->label('Tecnologías')
                            ->relationship('tecnologias', 'nombre')
                            ->multiple()
                            ->searchable()
                            ->preload(),

                    ])
                    ->columns(2),

                /*
                 |--------------------------------------------------------------------------
                 | Planificación
                 |--------------------------------------------------------------------------
                 */

                Section::make('Planificación')
                    ->schema([

                        Select::make('estado')
                            ->label('Estado')
                            ->options([
                                'pendiente' => 'Pendiente',
                                'en_progreso' => 'En progreso',
                                'completado' => 'Completado',
                            ])
                            ->default('pendiente')
                            ->required(),

                        DatePicker::make('fecha_inicio')
                            ->label('Fecha de inicio'),

                        DatePicker::make('fecha_fin')
                            ->label('Fecha de finalización'),

                    ])
                    ->columns(3),

                /*
                 |--------------------------------------------------------------------------
                 | Repositorio
                 |--------------------------------------------------------------------------
                 */

                Section::make('Repositorio')
                    ->schema([

                        TextInput::make('repositorio_url')
                            ->label('URL del repositorio')
                            ->url()
                            ->placeholder('https://github.com/...'),

                    ]),

            ]);
    }
}
