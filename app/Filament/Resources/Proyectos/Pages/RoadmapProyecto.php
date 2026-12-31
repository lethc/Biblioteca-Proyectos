<?php

namespace App\Filament\Resources\Proyectos\Pages;

use App\Enums\Estado;
use App\Filament\Columns\EntregaColumn;
use App\Filament\Resources\Proyectos\Forms\RoadmapItemForm;
use App\Filament\Resources\Proyectos\ProyectoResource;
use App\Models\RoadmapItem;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class RoadmapProyecto extends Page implements HasTable
{
    use InteractsWithRecord;
    use InteractsWithTable;

    public ?RoadmapItem $tareaSeleccionada = null;

    protected static string $resource = ProyectoResource::class;

    protected static ?string $title = 'Hoja de ruta';

    protected string $view =
        'filament.resources.proyectos.pages.roadmap-proyecto';

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel('tarea')
            ->pluralModelLabel('tareas')
            ->query(
                RoadmapItem::query()
                    ->where('proyecto_id', $this->record->id)
                    ->with('responsable')
            )
            ->defaultSort(fn (Builder $query) => $query->porUrgencia())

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

                    ->badge(),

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

                EntregaColumn::make()
                    ->date('d M'),

                TextColumn::make('inicio_real')

                    ->label('Empezó')

                    ->date('d M')

                    ->placeholder('—'),

                TextColumn::make('fin_real')

                    ->label('Terminó')

                    ->date('d M')

                    ->placeholder('—'),

            ])
            ->filters([
                SelectFilter::make('estado')
                    ->options(Estado::class),

                SelectFilter::make('responsable_id')
                    ->label('Responsable')
                    ->options(fn () => $this->record->equipo()->pluck('name', 'id')),
            ])
            ->emptyStateHeading('Todavía no hay tareas')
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
                        RoadmapItemForm::schema($this->record)
                    ),
                DeleteAction::make(),
            ]);
    }

    protected function getHeaderActions(): array
    {
        return [

            Action::make('volver')
                ->label('Proyecto')
                ->icon('heroicon-o-arrow-left')
                ->color('gray')
                ->url(ProyectoResource::getUrl('vista', ['record' => $this->record])),

            Action::make('gantt')
                ->label('Gantt')
                ->icon('heroicon-o-chart-bar')
                ->color('gray')
                ->url(ProyectoResource::getUrl('gantt', ['record' => $this->record])),

            Action::make('crearTarea')

                ->label('Nueva tarea')

                ->authorize(fn () => Auth::user()->can('update', $this->record))

                ->icon('heroicon-o-plus')

                ->form(
                    RoadmapItemForm::schema($this->record)
                )

                ->action(function (array $data) {

                    RoadmapItem::create([

                        ...$data,

                        'proyecto_id' => $this->record->id,

                    ]);

                    Notification::make()

                        ->title('Tarea creada')

                        ->success()

                        ->send();
                }),

        ];
    }
}
