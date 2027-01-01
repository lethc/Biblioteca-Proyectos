<?php

namespace App\Filament\Resources\Grupos\Pages;

use App\Filament\Concerns\ConTablero;
use App\Filament\Resources\Grupos\GrupoResource;
use App\Filament\Resources\Grupos\Schemas\GrupoForm;
use App\Models\Grupo;
use App\Models\Proyecto;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Resources\Pages\Page;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

/**
 * Quién hay en cada grupo, en qué trabajan y quién sigue sin uno.
 */
class ListGrupos extends Page
{
    use ConTablero;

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
            $this->cambiarVistaAction()->visible(fn () => Grupo::exists()),
            Action::make('crear')
                ->label('Crear grupo')
                ->url(GrupoResource::getUrl('create')),
        ];
    }

    /** Sin grupo de destino, la persona se queda sin ninguno. */
    public function mover(int $persona, ?int $grupo = null): void
    {
        $this->moverVarias([$persona], $grupo);
    }

    public function moverVarias(array $elegidas, ?int $destino = null): void
    {
        $grupo = $destino === null ? null : Grupo::findOrFail($destino);
        $personas = $this->tarjetas()->findOrFail(array_filter($elegidas, is_int(...)))
            ->each(fn (User $persona) => Gate::authorize('update', $persona))
            ->where('grupo_id', '!==', $grupo?->id);

        if ($personas->isEmpty()) {
            return;
        }

        $origenes = $personas->pluck('grupo_id', 'id')->all();
        $this->colocar($personas, $grupo?->id);

        $una = $personas->count() === 1;
        $quien = $una ? $personas->first()->name : "{$personas->count()} personas";

        $this->avisarDelMovimiento($grupo
            ? $quien.($una ? ' está' : ' están')." ahora en {$grupo->nombre}"
            : $quien.($una ? ' se ha' : ' se han').' quedado sin grupo', $origenes, $grupo?->id);
    }

    protected function tarjetas(): Builder
    {
        return User::where(fn ($query) => $query->practicantes()->orWhereNotNull('grupo_id'));
    }

    protected function columnas(): Builder
    {
        return Grupo::query();
    }

    protected function campo(): string
    {
        return 'grupo_id';
    }

    protected function colocar(Collection $tarjetas, ?int $columna): void
    {
        $tarjetas->each->update(['grupo_id' => $columna]);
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
        $sueltos = User::practicantes()->whereNull('grupo_id')->with('tecnologias', 'roles')->orderBy('name')->get();

        if ($this->enTablero()) {
            return [
                'grupos' => Grupo::with(['usuarios' => fn ($query) => $query->orderBy('name')])->orderBy('nombre')->get(),
                'sueltos' => $sueltos,
            ];
        }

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
            'sueltos' => $sueltos,
        ];
    }
}
