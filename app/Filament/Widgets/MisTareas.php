<?php

namespace App\Filament\Widgets;

use App\Enums\Estado;
use App\Filament\Resources\Proyectos\Forms\RoadmapItemForm;
use App\Filament\Resources\Proyectos\ProyectoResource;
use App\Models\RoadmapItem;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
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
            ->modelLabel('tarea')
            ->pluralModelLabel('tareas')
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
                WHEN 'pausado' THEN 3
                WHEN 'completado' THEN 4
                ELSE 5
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
                    ->badge(),

                TextColumn::make('progreso')
                    ->suffix('%')
                    ->sortable(),

                TextColumn::make('fecha_fin')
                    ->label('Entrega')
                    ->date('d/m/Y')
                    ->placeholder('—'),

            ])
            ->recordUrl(fn (RoadmapItem $record) => ProyectoResource::getUrl(
                'roadmap',
                ['record' => $record->proyecto_id],
            ))
            ->recordActions([

                Action::make('Actualizar')

                    ->label('Actualizar')

                    ->icon('heroicon-o-pencil-square')

                    ->color('primary')

                    ->schema(RoadmapItemForm::seguimiento())

                    ->fillForm(fn (RoadmapItem $record) => $record->only([
                        'estado', 'progreso', 'inicio_real', 'fin_real',
                    ]))

                    ->action(fn (RoadmapItem $record, array $data) => $record->update($data)),

                Action::make('completar')

                    ->label('Completar')

                    ->icon('heroicon-o-check-circle')

                    ->color('success')

                    ->hidden(fn (RoadmapItem $record) => in_array(
                        $record->estado,
                        [Estado::Completado, Estado::Cancelado],
                        true,
                    ))

                    ->requiresConfirmation()

                    ->schema(fn (RoadmapItem $record) => $record->inicio_real ? [] : [
                        DatePicker::make('inicio_real')
                            ->label('¿Cuándo la empezaste?')
                            ->helperText('Déjalo vacío si no te acuerdas.')
                            ->maxDate(fn () => RoadmapItem::hoy()),
                    ])

                    ->action(fn (RoadmapItem $record, array $data) => $record->update([
                        ...$data,
                        'estado' => Estado::Completado,
                    ])),

            ]);
    }

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return ! Auth::user()?->hasRole('admin');
    }
}
