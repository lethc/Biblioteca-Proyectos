<?php

namespace App\Filament\Actions;

use App\Enums\Estado;
use App\Filament\Resources\Proyectos\Forms\RoadmapItemForm;
use App\Models\Proyecto;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Una tarea para quien no tiene ninguna. Si no está en el equipo del proyecto, entra en él.
 */
class DarTareaAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'darTarea';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->record(fn (array $arguments) => User::practicantes()->findOrFail($arguments['persona'] ?? null))
            // Cambiar el equipo de cualquier proyecto es cosa del administrador.
            ->authorize(fn () => Auth::user()->hasRole('admin'))
            ->modalHeading(fn (User $record) => "Una tarea para {$record->name}")
            ->modalSubmitActionLabel('Crear tarea')
            ->schema([
                TextInput::make('titulo')
                    ->label('¿Qué hay que hacer?')
                    ->required()
                    ->maxLength(255),

                Select::make('proyecto')
                    ->label('Proyecto')
                    ->options(fn (User $record) => array_filter([
                        'Sus proyectos' => self::abiertos()->dondeParticipa($record)->pluck('nombre', 'id')->all(),
                        'Otros proyectos' => self::abiertos()
                            ->whereNotIn('id', Proyecto::dondeParticipa($record)->select('id'))
                            ->pluck('nombre', 'id')
                            ->all(),
                    ]))
                    ->default(fn (User $record) => self::abiertos()->dondeParticipa($record)->reorder()->latest('updated_at')->value('id'))
                    ->helperText(fn (Get $get, User $record) => self::proyecto($get('proyecto'))?->participa($record) === false
                        ? "{$record->name} entrará en el equipo de este proyecto."
                        : null)
                    ->live()
                    ->required(),

                Grid::make(3)->schema(RoadmapItemForm::prevision()),
            ])
            ->action(function (User $record, array $data): void {
                DB::transaction(function () use ($record, $data): void {
                    $proyecto = self::abiertos()->findOrFail($data['proyecto']);

                    if (! $proyecto->participa($record)) {
                        $proyecto->miembros()->attach($record);
                    }

                    $proyecto->roadmapItems()->create([
                        'titulo' => $data['titulo'],
                        'responsable_id' => $record->id,
                        'prioridad' => $data['prioridad'],
                        'fecha_inicio' => $data['fecha_inicio'] ?? null,
                        'fecha_fin' => $data['fecha_fin'] ?? null,
                    ]);
                });

                Notification::make()->title('Tarea creada')->success()->send();
            });
    }

    private static function abiertos(): Builder
    {
        return Proyecto::query()->whereIn('estado', Estado::abiertos())->orderBy('nombre');
    }

    private static function proyecto(mixed $id): ?Proyecto
    {
        return is_numeric($id) ? self::abiertos()->find($id) : null;
    }
}
