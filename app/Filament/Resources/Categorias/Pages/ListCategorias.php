<?php

namespace App\Filament\Resources\Categorias\Pages;

use App\Filament\Concerns\ConTablero;
use App\Filament\Resources\Categorias\CategoriaResource;
use App\Models\Categoria;
use App\Models\Proyecto;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

/**
 * Qué proyectos hay en cada categoría y cuáles siguen sin una.
 */
class ListCategorias extends Page
{
    use ConTablero;

    /** Los más recientes de cada categoría. El resto se ve en la lista de proyectos. */
    public const A_LA_VISTA = 5;

    protected static string $resource = CategoriaResource::class;

    protected static ?string $title = 'Categorías';

    protected string $view = 'filament.resources.categorias.pages.categorias';

    public function getBreadcrumbs(): array
    {
        return [];
    }

    protected function getHeaderActions(): array
    {
        return [
            $this->cambiarVistaAction()->visible(fn () => Categoria::exists()),
            CreateAction::make()
                ->model(Categoria::class)
                ->schema(fn (Schema $schema) => CategoriaResource::form($schema))
                ->label('Nueva categoría')
                ->modalHeading('Nueva categoría')
                ->modalWidth('lg')
                ->createAnother(false),
        ];
    }

    public function editarAction(): EditAction
    {
        return EditAction::make('editar')
            ->record(fn (array $arguments) => Categoria::findOrFail($arguments['categoria'] ?? null))
            ->schema(fn (Schema $schema) => CategoriaResource::form($schema))
            ->modalHeading('Editar categoría')
            ->modalWidth('lg');
    }

    public function eliminarAction(): DeleteAction
    {
        return DeleteAction::make('eliminar')
            // Sin findOrFail: se vuelve a buscar después de eliminarla.
            ->record(fn (array $arguments) => Categoria::find($arguments['categoria'] ?? null))
            ->modalHeading(fn (Categoria $record) => "¿Eliminar «{$record->nombre}»?")
            ->modalDescription(fn (Categoria $record) => $record->proyectos()->exists()
                ? 'Sus proyectos no se borran.'
                : 'No tiene proyectos.')
            ->modalSubmitActionLabel('Eliminar')
            ->successNotificationTitle('Categoría eliminada')
            ->schema(fn (Categoria $record) => [
                Select::make('destino')
                    ->label(trans_choice('{1} Su proyecto pasa a|[2,*] Sus :count proyectos pasan a', $record->proyectos()->count()))
                    ->options(fn () => Categoria::porNombre(Categoria::whereKeyNot($record->id))->pluck('nombre', 'id'))
                    ->placeholder('Sin categoría')
                    ->visible($record->proyectos()->exists()),
            ])
            ->using(function (Categoria $record, array $data) {
                $record->eliminar(Categoria::find($data['destino'] ?? null));

                return true;
            });
    }

    /** Sin categoría de destino, el proyecto se queda sin ninguna. */
    public function mover(int $proyecto, ?int $categoria = null): void
    {
        $this->moverVarias([$proyecto], $categoria);
    }

    public function moverVarias(array $elegidas, ?int $destino = null): void
    {
        $categoria = $destino === null ? null : Categoria::findOrFail($destino);
        $proyectos = $this->tarjetas()->findOrFail(array_filter($elegidas, is_int(...)))
            ->each(fn (Proyecto $proyecto) => Gate::authorize('update', $proyecto))
            ->where('categoria_id', '!==', $categoria?->id);

        if ($proyectos->isEmpty()) {
            return;
        }

        $origenes = $proyectos->pluck('categoria_id', 'id')->all();
        $this->colocar($proyectos, $categoria?->id);

        $uno = $proyectos->count() === 1;
        $cual = $uno ? "«{$proyectos->first()->nombre}»" : "{$proyectos->count()} proyectos";

        $this->avisarDelMovimiento($categoria
            ? $cual.($uno ? ' está' : ' están')." ahora en {$categoria->nombre}"
            : $cual.($uno ? ' se ha' : ' se han').' quedado sin categoría', $origenes, $categoria?->id);
    }

    protected function tarjetas(): Builder
    {
        return Proyecto::query();
    }

    protected function columnas(): Builder
    {
        return Categoria::query();
    }

    protected function campo(): string
    {
        return 'categoria_id';
    }

    protected function colocar(Collection $tarjetas, ?int $columna): void
    {
        // No es trabajar en ellos: no cuentan como los últimos proyectos tocados.
        Proyecto::withoutTimestamps(fn () => $tarjetas->each->update(['categoria_id' => $columna]));
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        if ($this->enTablero()) {
            $todos = fn ($query) => $query->with('usuario')->orderBy('nombre');

            return [
                'categorias' => Categoria::porNombre(Categoria::with(['proyectos' => $todos])),
                'sueltos' => $todos(Proyecto::whereNull('categoria_id'))->get(),
            ];
        }

        $recientes = fn ($query) => $query->with('usuario')->latest()->latest('id')->limit(self::A_LA_VISTA);

        return [
            'categorias' => Categoria::porNombre(Categoria::withCount('proyectos')->with(['proyectos' => $recientes])),
            'sueltos' => $recientes(Proyecto::whereNull('categoria_id'))->get(),
            'cuantosSueltos' => Proyecto::whereNull('categoria_id')->count(),
        ];
    }
}
