<?php

namespace App\Filament\Resources\Proyectos\Pages;

use App\Filament\Resources\Proyectos\Forms\RoadmapItemForm;
use App\Filament\Resources\Proyectos\ProyectoResource;
use App\Models\ChecklistItem;
use App\Models\RoadmapItem;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class RoadmapProyecto extends Page implements HasTable
{
    use InteractsWithRecord;
    use InteractsWithTable;

    public int $totalTareas = 0;

    public int $pendientes = 0;

    public int $enProgreso = 0;

    public int $completadas = 0;

    public int $avanceGeneral = 0;

    public ?RoadmapItem $tareaSeleccionada = null;

    protected static string $resource = ProyectoResource::class;

    protected string $view =
        'filament.resources.proyectos.pages.roadmap-proyecto';

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);

        $items = $this->record->roadmapItems;

        $this->totalTareas = $items->count();

        $this->pendientes = $items
            ->where('estado', 'pendiente')
            ->count();

        $this->enProgreso = $items
            ->where('estado', 'en_progreso')
            ->count();

        $this->completadas = $items
            ->where('estado', 'completado')
            ->count();

        $this->avanceGeneral = $this->totalTareas > 0
            ? round($items->avg('progreso'))
            : 0;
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

                    ->label('Tarea')

                    ->searchable()

                    ->sortable()

                    ->weight('semibold')
                    ->description(fn (RoadmapItem $record) => filled($record->descripcion)
                            ? Str::limit(strip_tags($record->descripcion), 40)
                            : null
                    ),

                TextColumn::make('responsable.name')

                    ->label('Responsable')

                    ->badge()

                    ->color('primary')

                    ->icon('heroicon-m-user'),

                TextColumn::make('estado')

                    ->label('Estado')

                    ->badge()

                    ->formatStateUsing(fn (string $state) => match ($state) {

                        'pendiente' => 'Pendiente',

                        'en_progreso' => 'En progreso',

                        'completado' => 'Completado',

                        default => ucfirst($state),

                    })

                    ->color(fn (string $state) => match ($state) {

                        'pendiente' => 'gray',

                        'en_progreso' => 'warning',

                        'completado' => 'success',

                        default => 'gray',

                    })

                    ->icon(fn (string $state) => match ($state) {

                        'pendiente' => 'heroicon-m-clock',

                        'en_progreso' => 'heroicon-m-play',

                        'completado' => 'heroicon-m-check-circle',

                        default => 'heroicon-m-question-mark-circle',

                    }),

                // TextColumn::make('prioridad')
                //     ->badge(),

                TextColumn::make('progreso')

                    ->label('Progreso')

                    ->html()

                    ->formatStateUsing(function ($state) {

                        return <<<HTML
                        <div class="flex items-center gap-3 min-w-[130px]">
                            <div class="h-2 flex-1 rounded-full bg-gray-200 dark:bg-gray-700 overflow-hidden">
                                <div
                                    class="h-full bg-primary-500"
                                    style="width: {$state}%"
                                ></div>
                            </div>
                            <span class="text-xs text-gray-500 dark:text-gray-400 w-9 text-right">
                                {$state}%
                            </span>
                        </div>

                        HTML;

                    })

                    ->sortable(),

                TextColumn::make('fecha_inicio')

                    ->label('Inicio')

                    ->date('d M')

                    ->placeholder('—'),

                TextColumn::make('fecha_fin')

                    ->label('Entrega')

                    ->date('d M')

                    ->placeholder('—'),

            ])
            ->actions([
                ViewAction::make()
                    ->mountUsing(function (RoadmapItem $record) {
                        $this->tareaSeleccionada = $record->load('checklistItems');
                    })
                    ->slideOver()
                    ->modalHeading('Detalle de la tarea')
                    ->modalWidth('4xl')
                    ->modalContent(fn (RoadmapItem $record) => view(
                        'filament.roadmap.detalle-tarea',
                        [
                            'tarea' => $record,
                        ],
                    )),

                EditAction::make()
                    ->schema(
                        RoadmapItemForm::schema()
                    ),
                DeleteAction::make(),
            ]);
    }

    protected function getHeaderActions(): array
    {
        return [

            Action::make('crearTarea')

                ->label('Nueva tarea')

                ->icon('heroicon-o-plus')

                ->form(
                    RoadmapItemForm::schema()
                )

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

    public function crearChecklistAction(): Action
    {
        return Action::make('crearChecklist')

            ->label('Nueva subtarea')

            ->icon('heroicon-m-plus')

            ->modalHeading('Nueva subtarea')

            ->form([

                TextInput::make('titulo')
                    ->label('Título')
                    ->required()
                    ->maxLength(255),

            ])

            ->action(function (array $data) {

                ChecklistItem::create([

                    'roadmap_item_id' => 1,

                    'titulo' => $data['titulo'],

                ]);

                Notification::make()

                    ->title('Subtarea creada')

                    ->success()

                    ->send();

            });
    }
}
