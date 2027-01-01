<?php

namespace App\Filament\Resources\Grupos\Pages;

use App\Filament\Resources\Grupos\GrupoResource;
use App\Filament\Resources\Grupos\Schemas\GrupoForm;
use App\Models\Grupo;
use App\Models\Proyecto;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Illuminate\Support\Facades\Gate;

/**
 * Quién hay en cada grupo, en qué trabajan y quién sigue sin uno.
 */
class ListGrupos extends Page
{
    protected static string $resource = GrupoResource::class;

    protected static ?string $title = 'Grupos';

    protected string $view = 'filament.resources.grupos.pages.grupos';

    public function getBreadcrumbs(): array
    {
        return [];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('crear')
                ->label('Crear grupo')
                ->url(GrupoResource::getUrl('create')),
        ];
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

    public function anadirAction(): Action
    {
        return Action::make('anadir')
            ->record(fn (array $arguments) => Grupo::findOrFail($arguments['grupo'] ?? null))
            ->authorize('update')
            ->modalHeading(fn (Grupo $record) => "Añadir a {$record->nombre}")
            ->modalWidth('md')
            ->modalSubmitActionLabel('Añadir')
            ->schema([
                GrupoForm::personas(Select::make('personas'), fn (Grupo $record) => User::practicantes()
                    ->where(fn ($query) => $query->whereNull('grupo_id')->orWhere('grupo_id', '!=', $record->id)))
                    ->label('Personas')
                    ->required(),
            ])
            ->action(fn (Grupo $record, array $data) => User::whereKey($data['personas'])->update(['grupo_id' => $record->id]))
            ->successNotificationTitle('Añadidos al grupo');
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $proyectos = Proyecto::abiertos()
            ->with(['usuario', 'miembros', 'roadmapItems'])
            // Sin fecha de entrega, al final.
            ->orderByRaw('fecha_fin is null')
            ->orderBy('fecha_fin')
            ->get();

        return [
            'grupos' => Grupo::with([
                'usuarios' => fn ($query) => $query->with('tecnologias', 'roles')->orderBy('name'),
            ])->orderBy('nombre')->get()->each(fn (Grupo $grupo) => $grupo->setRelation('proyectos', $proyectos
                ->filter(fn (Proyecto $proyecto) => $proyecto->equipo()->contains('grupo_id', $grupo->id)))),
            'sueltos' => User::practicantes()->whereNull('grupo_id')->with('tecnologias', 'roles')->orderBy('name')->get(),
        ];
    }
}
