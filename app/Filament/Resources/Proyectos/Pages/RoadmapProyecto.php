<?php

namespace App\Filament\Resources\Proyectos\Pages;

use App\Filament\Resources\Proyectos\ProyectoResource;
use App\Models\RoadmapItem;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;

class RoadmapProyecto extends Page implements HasTable
{
    use InteractsWithRecord;
    use InteractsWithTable;

    protected static string $resource = ProyectoResource::class;

    protected string $view =
        'filament.resources.proyectos.pages.roadmap-proyecto';

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
    }

    public function getRoadmapItems()
    {
        return $this->record
            ->roadmapItems()
            ->with('responsable')
            ->latest()
            ->get();
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                RoadmapItem::query()
                    ->where('proyecto_id', $this->record->id)
                    ->with('responsable')
            )

            ->columns([

                TextColumn::make('titulo')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('responsable.name')
                    ->label('Responsable'),

                TextColumn::make('estado')
                    ->badge(),

                TextColumn::make('prioridad')
                    ->badge(),

                TextColumn::make('progreso')
                    ->suffix('%')
                    ->sortable(),

                TextColumn::make('fecha_inicio')
                    ->date(),

                TextColumn::make('fecha_fin')
                    ->date(),

            ])
            ->actions([

                EditAction::make()

                    ->schema([

                        TextInput::make('titulo')
                            ->required(),

                        Textarea::make('descripcion'),

                        Select::make('estado')

                            ->options([
                                'pendiente' => 'Pendiente',
                                'en_progreso' => 'En progreso',
                                'completado' => 'Completado',
                            ])

                            ->required(),

                        Select::make('prioridad')

                            ->options([
                                'baja' => 'Baja',
                                'media' => 'Media',
                                'alta' => 'Alta',
                            ])

                            ->required(),

                        TextInput::make('progreso')
                            ->numeric()
                            ->suffix('%'),

                        DatePicker::make('fecha_inicio'),

                        DatePicker::make('fecha_fin'),

                    ]),

                DeleteAction::make(),

            ]);
    }

    protected function getHeaderActions(): array
    {
        return [

            Action::make('crearTarea')

                ->label('Nueva tarea')

                ->icon('heroicon-o-plus')

                ->form([

                    TextInput::make('titulo')
                        ->required(),

                    Textarea::make('descripcion'),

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

                    DatePicker::make('fecha_inicio'),

                    DatePicker::make('fecha_fin'),

                ])

                ->action(function (array $data) {

                    RoadmapItem::create([

                        ...$data,

                        'proyecto_id' => $this->record->id,

                        'responsable_id' => $this->record->user_id,

                        'progreso' => 0,

                    ]);

                    Notification::make()

                        ->title('Tarea creada')

                        ->success()

                        ->send();
                }),

        ];
    }
}
