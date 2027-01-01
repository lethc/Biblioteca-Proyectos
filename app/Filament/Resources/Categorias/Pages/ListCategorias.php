<?php

namespace App\Filament\Resources\Categorias\Pages;

use App\Filament\Concerns\ConIndice;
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
 * Las categorías y, al lado, los proyectos de la elegida.
 */
class ListCategorias extends Page
{
    use ConIndice;

    /** Los más recientes. El resto se ve en la lista de proyectos. */
    public const A_LA_VISTA = 15;

    protected static string $resource = CategoriaResource::class;

    protected static ?string $title = 'Categorías';

    protected string $view = 'filament.resources.categorias.pages.categorias';

    /** El proyecto que se acaba de elegir para traerlo a la categoría. */
    public int|string|null $nuevo = null;

    protected static function enLaDireccion(): string
    {
        return 'categoria';
    }

    public function getBreadcrumbs(): array
    {
        return [];
    }

    public function crearAction(): CreateAction
    {
        return CreateAction::make('crear')
            ->model(Categoria::class)
            ->schema(fn (Schema $schema) => CategoriaResource::form($schema))
            ->label('Nueva categoría')
            ->modalHeading('Nueva categoría')
            ->modalWidth('lg')
            ->createAnother(false)
            ->successNotificationTitle('Categoría creada')
            ->after(fn (Categoria $record) => $this->elegido = $record->id);
    }

    public function editarAction(): EditAction
    {
        return EditAction::make('editar')
            ->record(fn (array $arguments) => Categoria::findOrFail($arguments['categoria'] ?? null))
            ->schema(fn (Schema $schema) => CategoriaResource::form($schema))
            ->modalHeading('Editar categoría')
            ->modalWidth('lg');
    }

    public function borrarAction(): DeleteAction
    {
        return DeleteAction::make('borrar')
            // Sin findOrFail: se vuelve a buscar después de borrarla.
            ->record(fn (array $arguments) => Categoria::find($arguments['categoria'] ?? null))
            ->modalHeading(fn (Categoria $record) => "¿Borrar «{$record->nombre}»?")
            ->modalDescription(fn (Categoria $record) => $record->proyectos()->exists()
                ? 'Sus proyectos no se borran.'
                : 'No tiene proyectos.')
            ->modalSubmitActionLabel('Borrar')
            ->successNotificationTitle('Categoría borrada')
            ->schema(fn (Categoria $record) => [
                Select::make('destino')
                    ->label(trans_choice('{1} Su proyecto pasa a|[2,*] Sus :count proyectos pasan a', $record->proyectos()->count()))
                    ->options(fn () => Categoria::porNombre(Categoria::whereKeyNot($record->id))->pluck('nombre', 'id'))
                    ->placeholder('Sin categoría')
                    ->visible($record->proyectos()->exists()),
            ])
            ->using(function (Categoria $record, array $data) {
                $record->eliminar(Categoria::find($data['destino'] ?? null));
                $this->elegido = null;

                return true;
            });
    }

    /** Trae un proyecto en cuanto se elige su nombre. */
    public function traer(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('nuevo')
                ->hiddenLabel()
                ->label('Traer un proyecto')
                ->placeholder('Traer un proyecto por su nombre')
                ->searchable()
                ->options(fn () => Proyecto::with('categoria')
                    ->orderBy('nombre')
                    ->get()
                    ->where('categoria_id', '!==', $this->categoriaElegida()?->id)
                    ->mapWithKeys(fn (Proyecto $proyecto) => [
                        $proyecto->id => $proyecto->categoria ? "{$proyecto->nombre} (ahora en {$proyecto->categoria->nombre})" : $proyecto->nombre,
                    ]))
                ->live()
                ->afterStateUpdated(function (int|string|null $state) {
                    $this->nuevo = null;

                    if (filled($state) && $categoria = $this->categoriaElegida()) {
                        $this->mover((int) $state, $categoria->id);
                    }
                }),
        ]);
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

    private function categoriaElegida(): ?Categoria
    {
        return Categoria::find($this->eleccion($this->claves())['clave']);
    }

    /** @return array<int, int|string> */
    private function claves(): array
    {
        return [
            ...Categoria::porNombre()->modelKeys(),
            ...(Proyecto::whereNull('categoria_id')->exists() ? [self::SUELTOS] : []),
        ];
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $eleccion = $this->eleccion($this->claves());
        $categorias = Categoria::porNombre(Categoria::withCount('proyectos'));
        $categoria = $categorias->find($eleccion['clave']);
        $cuantosSueltos = Proyecto::whereNull('categoria_id')->count();

        return [
            ...$eleccion,
            'categorias' => $categorias,
            'cuantosSueltos' => $cuantosSueltos,
            'categoria' => $categoria,
            'proyectos' => Proyecto::where('categoria_id', $categoria?->id)->with('usuario')->latest()->latest('id')->limit(self::A_LA_VISTA)->get(),
            'cuantos' => $categoria->proyectos_count ?? $cuantosSueltos,
        ];
    }
}
