<?php

namespace App\Filament\Resources\Proyectos\Infolists;

use Filament\Infolists\Components\Grid;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Infolist;

class RoadmapItemInfolist
{
    public static function make(Infolist $infolist): Infolist
    {
        return $infolist

            ->schema([

                Section::make('Información')
                    ->schema([

                        TextEntry::make('titulo')
                            ->label('Título')
                            ->weight('bold')
                            ->size(TextEntry\TextEntrySize::Large),

                        TextEntry::make('descripcion')
                            ->label('Descripción')
                            ->markdown()
                            ->columnSpanFull(),

                    ]),

                Section::make('Seguimiento')

                    ->schema([

                        Grid::make(2)

                            ->schema([

                                TextEntry::make('estado')
                                    ->badge(),

                                TextEntry::make('prioridad')
                                    ->badge(),

                                IconEntry::make('progreso')

                                    ->label('Completada')

                                    ->boolean()

                                    ->state(fn ($record) => $record->estado === 'completado'),

                                TextEntry::make('progreso')
                                    ->suffix('%'),

                                TextEntry::make('fecha_inicio')
                                    ->date(),

                                TextEntry::make('fecha_fin')
                                    ->date(),

                            ]),

                    ]),

            ]);
    }
}
