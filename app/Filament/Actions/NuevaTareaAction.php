<?php

namespace App\Filament\Actions;

use App\Filament\Resources\Proyectos\Forms\RoadmapItemForm;
use App\Filament\Resources\Proyectos\ProyectoResource;
use App\Models\Proyecto;
use App\Models\RoadmapItem;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Crear una tarea sin pasar por el proyecto. Si el proyecto no existe, se crea con ella.
 */
class NuevaTareaAction extends Action
{
    private const PROYECTO_NUEVO = 'nuevo';

    public static function getDefaultName(): ?string
    {
        return 'nuevaTarea';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label('Nueva tarea')
            ->icon('heroicon-o-plus')
            ->modalSubmitActionLabel('Crear tarea')
            ->schema([
                TextInput::make('titulo')
                    ->label('¿Qué hay que hacer?')
                    ->required()
                    ->maxLength(255),

                Select::make('proyecto')
                    ->label('Proyecto')
                    ->options(fn () => self::proyectos()->pluck('nombre', 'id')
                        ->put(self::PROYECTO_NUEVO, '+ Proyecto nuevo'))
                    ->default(fn () => self::proyectos()->reorder()->latest('updated_at')->value('id') ?? self::PROYECTO_NUEVO)
                    ->selectablePlaceholder(false)
                    ->live()
                    ->afterStateUpdated(fn (Set $set, $state) => $set(
                        'responsable_id',
                        self::responsablePorDefecto(self::proyecto($state)),
                    ))
                    ->required(),

                TextInput::make('nombre_proyecto')
                    ->label('Nombre del proyecto nuevo')
                    ->helperText('Podrás completar el resto de la ficha después.')
                    ->maxLength(255)
                    ->visible(fn (Get $get) => $get('proyecto') === self::PROYECTO_NUEVO)
                    ->required(),

                Select::make('responsable_id')
                    ->label('Responsable')
                    ->options(fn (Get $get) => self::proyecto($get('proyecto'))?->equipo()->pluck('name', 'id') ?? [])
                    ->default(fn (Get $get) => self::responsablePorDefecto(self::proyecto($get('proyecto'))))
                    ->selectablePlaceholder(false)
                    ->visible(fn (Get $get) => self::proyecto($get('proyecto')) !== null)
                    ->required(),

                Grid::make(3)->schema(RoadmapItemForm::prevision()),
            ])
            ->action(function (array $data): void {
                $tarea = DB::transaction(function () use ($data): RoadmapItem {
                    $proyecto = $data['proyecto'] === self::PROYECTO_NUEVO
                        ? Proyecto::create(['user_id' => Auth::id(), 'nombre' => $data['nombre_proyecto']])
                        : self::proyectos()->findOrFail($data['proyecto']);

                    return $proyecto->roadmapItems()->create([
                        'titulo' => $data['titulo'],
                        'responsable_id' => $data['responsable_id'] ?? Auth::id(),
                        'prioridad' => $data['prioridad'],
                        'fecha_inicio' => $data['fecha_inicio'] ?? null,
                        'fecha_fin' => $data['fecha_fin'] ?? null,
                    ]);
                });

                Notification::make()
                    ->title('Tarea creada')
                    ->body("Está en la hoja de ruta de «{$tarea->proyecto->nombre}».")
                    ->success()
                    ->actions([
                        Action::make('ver')
                            ->label('Abrir la hoja de ruta')
                            ->url(ProyectoResource::getUrl('roadmap', ['record' => $tarea->proyecto_id])),
                    ])
                    ->send();

                $this->success();
            });
    }

    /**
     * Los proyectos donde quien crea la tarea puede escribir.
     */
    private static function proyectos(): Builder
    {
        return Proyecto::query()
            ->unless(
                Auth::user()->hasRole('admin'),
                fn (Builder $query) => $query->dondeParticipa(Auth::user()),
            )
            ->orderBy('nombre');
    }

    private static function proyecto(mixed $id): ?Proyecto
    {
        return is_numeric($id) ? self::proyectos()->find($id) : null;
    }

    private static function responsablePorDefecto(?Proyecto $proyecto): ?int
    {
        return $proyecto?->participa(Auth::user()) ? Auth::id() : $proyecto?->user_id;
    }
}
