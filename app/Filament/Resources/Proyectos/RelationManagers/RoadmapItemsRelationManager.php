<?php

namespace App\Filament\Resources\Proyectos\RelationManagers;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class RoadmapItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'roadmapItems';

    protected static ?string $title = 'Roadmap';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([

                Section::make('Información de tarea')
                    ->schema([

                        TextInput::make('titulo')
                            ->label('Título')
                            ->required(),
                        Select::make('responsable_id')
                            ->label('Responsable')
                            ->options(function () {

                                $proyecto = $this->ownerRecord;

                                $usuarios = collect([
                                    $proyecto->usuario,
                                ])->merge(
                                    $proyecto->miembros
                                );

                                return $usuarios
                                    ->unique('id')
                                    ->sortBy('name')
                                    ->pluck('name', 'id');

                            })
                            ->searchable()
                            ->preload(),
                        // ->visible(
                        //     fn () => $this->ownerRecord->isGrupal()
                        // ),
                        Textarea::make('descripcion')
                            ->label('Descripción')
                            ->rows(3)
                            ->columnSpanFull(),

                    ]),

                Section::make('Estado y progreso')
                    ->schema([

                        Select::make('estado')
                            ->options([
                                'pendiente' => 'Pendiente',
                                'en_progreso' => 'En progreso',
                                'completado' => 'Completado',
                            ])
                            ->default('pendiente')
                            ->required(),

                        Select::make('prioridad')
                            ->options([
                                'baja' => 'Baja',
                                'media' => 'Media',
                                'alta' => 'Alta',
                            ])
                            ->default('media')
                            ->required(),

                        TextInput::make('progreso')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->suffix('%')
                            ->default(0)
                            ->required(),

                    ])
                    ->columns(3),

                Section::make('Fechas')
                    ->schema([

                        DatePicker::make('fecha_inicio')
                            ->label('Inicio'),

                        DatePicker::make('fecha_fin')
                            ->label('Fin'),

                    ])
                    ->columns(2),

            ]);
    }

    public function table(Table $table): Table
    {
        return $table

            ->recordTitleAttribute('titulo')

            ->columns([

                TextColumn::make('titulo')
                    ->label('Tarea')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('responsable.name')
                    ->label('Responsable')
                    ->searchable(),

                TextColumn::make('estado')
                    ->badge()
                    ->colors([
                        'gray' => 'pendiente',
                        'warning' => 'en_progreso',
                        'success' => 'completado',
                    ]),

                TextColumn::make('prioridad')
                    ->badge()
                    ->colors([
                        'success' => 'baja',
                        'warning' => 'media',
                        'danger' => 'alta',
                    ]),

                TextColumn::make('progreso')
                    ->suffix('%')
                    ->sortable(),

                TextColumn::make('fecha_inicio')
                    ->date(),

                TextColumn::make('fecha_fin')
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
