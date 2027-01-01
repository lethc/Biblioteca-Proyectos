<?php

namespace App\Filament\Resources\Categorias\Pages;

use App\Filament\Resources\Categorias\CategoriaResource;
use App\Models\Categoria;
use App\Models\Proyecto;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Gate;

/**
 * Qué proyectos hay en cada categoría y cuáles siguen sin una.
 */
class ListCategorias extends Page
{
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
        $destino = $categoria === null ? null : Categoria::findOrFail($categoria);
        $proyecto = Proyecto::findOrFail($proyecto);
        Gate::authorize('update', $proyecto);

        // No es trabajar en él: no cuenta como el último proyecto tocado.
        Proyecto::withoutTimestamps(fn () => $proyecto->update(['categoria_id' => $destino?->id]));

        Notification::make()
            ->title($destino ? "«{$proyecto->nombre}» está ahora en {$destino->nombre}" : "«{$proyecto->nombre}» se ha quedado sin categoría")
            ->success()
            ->send();
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $recientes = fn ($query) => $query->with('usuario')->latest()->latest('id')->limit(self::A_LA_VISTA);

        return [
            'categorias' => Categoria::porNombre(Categoria::withCount('proyectos')->with(['proyectos' => $recientes])),
            'sueltos' => $recientes(Proyecto::whereNull('categoria_id'))->get(),
            'cuantosSueltos' => Proyecto::whereNull('categoria_id')->count(),
        ];
    }
}
