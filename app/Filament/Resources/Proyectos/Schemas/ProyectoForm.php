<?php

namespace App\Filament\Resources\Proyectos\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;

class ProyectoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([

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

                Section::make('Responsable y tecnologías')
                    ->schema([

                        Select::make('user_id')
                            ->label('Practicante')
                            ->relationship('usuario', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->visible(fn () => Auth::user()?->hasRole('admin'))
                            ->default(fn () => Auth::id()),

                        Select::make('tecnologias')
                            ->label('Tecnologías')
                            ->relationship('tecnologias', 'nombre')
                            ->multiple()
                            ->searchable()
                            ->preload(),

                    ])
                    ->columns(2),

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
