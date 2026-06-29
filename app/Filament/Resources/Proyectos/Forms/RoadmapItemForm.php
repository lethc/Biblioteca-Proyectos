<?php

namespace App\Filament\Resources\Proyectos\Forms;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Slider;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;

class RoadmapItemForm
{
    public static function schema(): array
    {
        return [
            Section::make('Información de la tarea')
                ->schema([
                    TextInput::make('titulo')
                        ->label('Título')
                        ->required()
                        ->maxLength(255),

                    RichEditor::make('descripcion')
                        ->label('Descripción')
                        ->toolbarButtons([
                            'bold',
                            'italic',
                            'bulletList',
                            'orderedList',
                            'link',
                        ])
                        // ->extraInputAttributes([
                        //     'style' => 'min-height:120px;',
                        // ])
                        ->columnSpanFull(),
                ]),

            Section::make('Seguimiento')
                ->schema([
                    Grid::make(2)
                        ->schema([
                            Select::make('estado')
                                ->required()
                                ->options([
                                    'pendiente' => 'Pendiente',
                                    'en_progreso' => 'En progreso',
                                    'completado' => 'Completado',
                                ])
                                ->default('pendiente'),

                            Select::make('prioridad')
                                ->required()
                                ->options([
                                    'baja' => 'Baja',
                                    'media' => 'Media',
                                    'alta' => 'Alta',
                                ])
                                ->default('media'),

                            DatePicker::make('fecha_inicio'),
                            DatePicker::make('fecha_fin'),

                            TextInput::make('progreso')
                                ->numeric()
                                ->suffix('%')
                                ->default(0)
                                ->minValue(0)
                                ->maxValue(100),
                            // Slider::make('progreso')
                            //     ->columnSpanFull()
                            //     ->minValue(0)
                            //     ->maxValue(100)
                            //     ->step(5)
                            //     ->default(0),
                        ]),
                ]),
        ];
    }
}
