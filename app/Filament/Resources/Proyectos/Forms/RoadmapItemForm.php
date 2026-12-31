<?php

namespace App\Filament\Resources\Proyectos\Forms;

use App\Enums\Estado;
use App\Models\Proyecto;
use App\Models\RoadmapItem;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Facades\Auth;

class RoadmapItemForm
{
    public static function schema(Proyecto $proyecto): array
    {
        return [
            Section::make('Información de la tarea')
                ->schema([
                    TextInput::make('titulo')
                        ->label('Título')
                        ->required()
                        ->maxLength(255),

                    Select::make('responsable_id')
                        ->label('Responsable')
                        ->options(fn ($record) => $proyecto->equipo()
                            // Quien salió del equipo sigue apareciendo en la tarea que ya tenía.
                            ->push($record instanceof RoadmapItem ? $record->responsable : null)
                            ->filter()
                            ->unique('id')
                            ->pluck('name', 'id'))
                        ->default(fn () => $proyecto->participa(Auth::user()) ? Auth::id() : $proyecto->user_id)
                        ->selectablePlaceholder(false)
                        ->required(),

                    RichEditor::make('descripcion')
                        ->label('Descripción')
                        ->toolbarButtons([
                            'bold',
                            'italic',
                            'bulletList',
                            'orderedList',
                            'link',
                        ])
                        ->columnSpanFull(),
                ]),

            Section::make('Previsión')
                ->schema([
                    Grid::make(3)->schema(self::prevision()),
                ]),

            Section::make('Seguimiento')
                ->schema([
                    Grid::make(2)->schema(self::seguimiento()),
                ]),
        ];
    }

    public static function prevision(): array
    {
        return [
            Select::make('prioridad')
                ->required()
                ->options([
                    'baja' => 'Baja',
                    'media' => 'Media',
                    'alta' => 'Alta',
                ])
                ->default('media'),

            DatePicker::make('fecha_inicio')
                ->label('Inicio previsto'),

            DatePicker::make('fecha_fin')
                ->label('Entrega prevista')
                ->afterOrEqual('fecha_inicio'),
        ];
    }

    /**
     * Estado, progreso y fechas reales: lo que también se actualiza desde «Mis tareas».
     */
    public static function seguimiento(): array
    {
        return [
            Select::make('estado')
                ->label('Estado')
                ->options(Estado::class)
                ->default(Estado::Pendiente)
                ->selectablePlaceholder(false)
                ->helperText(fn ($record) => self::tieneSubtareas($record) ? 'El progreso se calcula con las subtareas.' : null)
                ->live()
                ->required(),

            TextInput::make('progreso')
                ->label('Progreso')
                ->numeric()
                ->integer()
                ->suffix('%')
                ->default(0)
                ->minValue(0)
                ->maxValue(100)
                ->required()
                ->hidden(fn (Get $get, $record) => self::tieneSubtareas($record)
                    || in_array(self::estado($get), [Estado::Pendiente, Estado::Completado], true)),

            ...self::fechasReales(),
        ];
    }

    private static function fechasReales(): array
    {
        return [
            DatePicker::make('inicio_real')
                ->label('Se empezó el')
                ->helperText(fn (Get $get) => self::estado($get) === Estado::EnProgreso
                    ? 'Si la empiezas ahora, déjalo vacío: se pone hoy.'
                    : 'Déjalo vacío si no se sabe.')
                ->maxDate(fn () => RoadmapItem::hoy())
                ->hidden(fn (Get $get) => self::estado($get) === Estado::Pendiente),

            DatePicker::make('fin_real')
                ->label('Se terminó el')
                ->helperText('Si la terminas ahora, déjalo vacío: se pone hoy.')
                ->afterOrEqual('inicio_real')
                ->maxDate(fn () => RoadmapItem::hoy())
                ->visible(fn (Get $get) => self::estado($get) === Estado::Completado),
        ];
    }

    /**
     * Al crear una tarea, la página puede pasar el proyecto como registro.
     */
    private static function tieneSubtareas(mixed $record): bool
    {
        return $record instanceof RoadmapItem && $record->checklistItems()->exists();
    }

    private static function estado(Get $get): ?Estado
    {
        $estado = $get('estado');

        return $estado instanceof Estado ? $estado : Estado::tryFrom((string) $estado);
    }
}
