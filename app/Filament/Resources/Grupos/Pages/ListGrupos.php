<?php

namespace App\Filament\Resources\Grupos\Pages;

use App\Enums\Estado;
use App\Filament\Concerns\ConIndice;
use App\Filament\Resources\Grupos\GrupoResource;
use App\Models\Grupo;
use App\Models\Proyecto;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Gate;

/**
 * Los grupos y, al lado, quién hay en el elegido y en qué trabajan.
 */
class ListGrupos extends Page
{
    use ConIndice;

    protected static string $resource = GrupoResource::class;

    protected static ?string $title = 'Grupos';

    protected string $view = 'filament.resources.grupos.pages.grupos';

    /** La persona que se acaba de elegir para añadirla al grupo. */
    public int|string|null $nueva = null;

    protected static function enLaDireccion(): string
    {
        return 'grupo';
    }

    public function getBreadcrumbs(): array
    {
        return [];
    }

    public function crearAction(): CreateAction
    {
        return CreateAction::make('crear')
            ->model(Grupo::class)
            ->schema(fn (Schema $schema) => GrupoResource::form($schema))
            ->label('Crear grupo')
            ->modalHeading('Crear grupo')
            ->modalDescription('Después podrás añadir a su gente. Los miembros de un grupo se ven entre ellos en Compañeros.')
            ->modalWidth('lg')
            ->createAnother(false)
            ->successNotificationTitle('Grupo creado')
            ->after(fn (Grupo $record) => $this->elegido = $record->id);
    }

    public function editarAction(): EditAction
    {
        return EditAction::make('editar')
            ->record(fn (array $arguments) => Grupo::findOrFail($arguments['grupo'] ?? null))
            ->schema(fn (Schema $schema) => GrupoResource::form($schema))
            ->modalHeading('Editar grupo')
            ->modalWidth('lg');
    }

    public function borrarAction(): DeleteAction
    {
        return DeleteAction::make('borrar')
            // Sin findOrFail: se vuelve a buscar después de borrarlo.
            ->record(fn (array $arguments) => Grupo::find($arguments['grupo'] ?? null))
            ->modalHeading(fn (Grupo $record) => "¿Borrar «{$record->nombre}»?")
            ->modalDescription(fn (Grupo $record) => $record->avisoAlEliminar())
            ->modalSubmitActionLabel('Borrar')
            ->successNotificationTitle('Grupo borrado')
            ->after(fn () => $this->elegido = null);
    }

    /** Añade a una persona en cuanto se elige su nombre. */
    public function anadir(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('nueva')
                ->hiddenLabel()
                ->label('Añadir a alguien')
                ->placeholder('Añadir a alguien por su nombre')
                ->searchable()
                ->options(fn () => User::practicantes()
                    ->with('grupo')
                    ->orderBy('name')
                    ->get()
                    ->where('grupo_id', '!==', $this->grupoElegido()?->id)
                    ->mapWithKeys(fn (User $persona) => [
                        $persona->id => $persona->grupo ? "{$persona->name} (ahora en {$persona->grupo->nombre})" : $persona->name,
                    ]))
                ->live()
                ->afterStateUpdated(function (int|string|null $state) {
                    $this->nueva = null;

                    if (filled($state) && $grupo = $this->grupoElegido()) {
                        $this->mover((int) $state, $grupo->id);
                    }
                }),
        ]);
    }

    /** Sin grupo de destino, la persona se queda sin ninguno. */
    public function mover(int $persona, ?int $grupo = null): void
    {
        $destino = $grupo === null ? null : Grupo::findOrFail($grupo);
        $persona = User::where(fn ($query) => $query->practicantes()->orWhereNotNull('grupo_id'))->findOrFail($persona);
        Gate::authorize('update', $persona);

        $persona->update(['grupo_id' => $destino?->id]);

        Notification::make()
            ->title($destino ? "{$persona->name} está ahora en {$destino->nombre}" : "{$persona->name} se ha quedado sin grupo")
            ->success()
            ->send();
    }

    private function grupoElegido(): ?Grupo
    {
        return Grupo::find($this->eleccion($this->claves())['clave']);
    }

    /** @return array<int, int|string> */
    private function claves(): array
    {
        return [
            ...Grupo::orderBy('nombre')->pluck('id'),
            ...(User::practicantes()->whereNull('grupo_id')->exists() ? [self::SUELTOS] : []),
        ];
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $eleccion = $this->eleccion($this->claves());
        $sueltos = User::practicantes()->whereNull('grupo_id')->orderBy('name')->get();
        $grupos = Grupo::withCount('usuarios')->orderBy('nombre')->get();
        $grupo = $grupos->find($eleccion['clave']);

        return [
            ...$eleccion,
            'grupos' => $grupos,
            'sueltos' => $sueltos,
            'grupo' => $grupo,
            'personas' => ($grupo ? $grupo->usuarios()->orderBy('name')->get() : $sueltos)->load([
                'tecnologias',
                'roles',
                'tareas' => fn ($query) => $query->where('estado', Estado::EnProgreso)->porUrgencia(),
            ]),
            'proyectos' => $grupo
                ? Proyecto::abiertos()
                    ->deGrupo([$grupo->id])
                    ->with('roadmapItems')
                    // Sin fecha de entrega, al final.
                    ->orderByRaw('fecha_fin is null')
                    ->orderBy('fecha_fin')
                    ->get()
                : collect(),
        ];
    }
}
