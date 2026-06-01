<?php

namespace App\Filament\Widgets;

use App\Models\RoadmapItem;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class MisTareas extends TableWidget
{
    public function table(Table $table): Table
    {
        return $table
            ->query(
                fn (): Builder => RoadmapItem::query()

                    ->with('proyecto')

                    ->where(
                        'responsable_id',
                        auth()->id()
                    )

                    ->orderByRaw("
            CASE estado
                WHEN 'pendiente' THEN 1
                WHEN 'en_progreso' THEN 2
                WHEN 'completado' THEN 3
            END
        ")
            )

            ->heading('Mis tareas')

            ->columns([

                TextColumn::make('titulo')
                    ->label('Tarea')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('proyecto.nombre')
                    ->label('Proyecto')
                    ->searchable(),

                TextColumn::make('estado')
                    ->badge()
                    ->colors([
                        'gray' => 'pendiente',
                        'warning' => 'en_progreso',
                        'success' => 'completado',
                    ]),

                // TextColumn::make('prioridad')
                //     ->badge()
                //     ->colors([
                //         'success' => 'baja',
                //         'warning' => 'media',
                //         'danger' => 'alta',
                //     ]),

                TextColumn::make('progreso')
                    ->suffix('%')
                    ->sortable(),

                TextColumn::make('fecha_fin')
                    ->label('Entrega')
                    ->date(),

            ])
            ->recordActions([

                Action::make('Actualizar')

                    ->label('Actualizar')

                    ->icon('heroicon-o-pencil-square')

                    ->color('primary')

                    ->form([

                        Select::make('estado')

                            ->options([
                                'pendiente' => 'Pendiente',
                                'en_progreso' => 'En progreso',
                                'completado' => 'Completado',
                            ])

                            ->required(),

                        TextInput::make('progreso')

                            ->numeric()

                            ->minValue(0)

                            ->maxValue(100)

                            ->suffix('%')

                            ->required(),

                    ])

                    ->fillForm(fn (RoadmapItem $record) => [

                        'estado' => $record->estado,

                        'progreso' => $record->progreso,

                    ])

                    ->action(function (
                        RoadmapItem $record,
                        array $data
                    ) {

                        if ((int) $data['progreso'] >= 100) {

                            $data['estado'] = 'completado';
                        }

                        $record->update($data);

                    }),
                Action::make('completar')

                    ->label('Completar')

                    ->icon('heroicon-o-check-circle')

                    ->color('success')

                    ->hidden(
                        fn (RoadmapItem $record) => $record->estado === 'completado'
                    )

                    ->requiresConfirmation()

                    ->action(function (RoadmapItem $record) {

                        $record->update([

                            'estado' => 'completado',

                            'progreso' => 100,

                        ]);

                    }),

            ]);
    }

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return ! Auth::user()?->hasRole('admin');
    }
}
