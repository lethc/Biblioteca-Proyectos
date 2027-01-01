<?php

namespace App\Filament\Resources\Proyectos\Pages\Concerns;

use App\Enums\Estado;
use App\Filament\Actions\VerTareaAction;
use App\Filament\Resources\Proyectos\Forms\RoadmapItemForm;
use App\Models\RoadmapItem;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;

/**
 * Las tareas de un proyecto, en su ficha: todos las miran y su equipo las cambia.
 */
trait ConTareas
{
    /** Cuáles se enseñan: todas, abiertas, atrasadas o mias. */
    #[Url(as: 'tareas', except: 'todas')]
    public string $filtroTareas = 'todas';

    #[Url(as: 'buscar', except: '')]
    public string $buscarTarea = '';

    public function quitarFiltros(): void
    {
        $this->reset('filtroTareas', 'buscarTarea');
    }

    /**
     * Fuera de la hoja de ruta no se ven los filtros, y al volver faltarían tareas sin saber por qué.
     */
    public function updatedTab(): void
    {
        $this->quitarFiltros();
    }

    /**
     * Las filas que pide el filtro. El calendario sigue siendo el del proyecto entero.
     *
     * @param  Collection<int, array<string, mixed>>  $filas
     * @return Collection<int, array<string, mixed>>
     */
    protected function filtrarTareas(Collection $filas): Collection
    {
        $buscado = self::sinAcentos($this->buscarTarea);

        return $filas
            ->filter(fn (array $fila) => $this->entraEnElFiltro($fila['tarea'], $this->filtroTareas))
            ->filter(fn (array $fila) => $buscado === '' || str_contains(
                self::sinAcentos($fila['tarea']->titulo.' '.$fila['tarea']->responsable?->name),
                $buscado,
            ))
            ->values();
    }

    /**
     * Los filtros que sirven de algo en este proyecto, con cuántas tareas tiene cada uno.
     *
     * @param  Collection<int, array<string, mixed>>  $filas
     * @return array<string, array{string, int}>
     */
    protected function filtrosDeTareas(Collection $filas): array
    {
        $nombres = ['todas' => 'Todas', 'abiertas' => 'Abiertas', 'atrasadas' => 'Atrasadas', 'mias' => 'Mías'];

        return collect($nombres)
            ->map(fn (string $nombre, string $filtro) => [
                $nombre,
                $filas->filter(fn (array $fila) => $this->entraEnElFiltro($fila['tarea'], $filtro))->count(),
            ])
            ->filter(fn (array $filtro, string $clave) => $clave === 'todas'
                || $clave === $this->filtroTareas
                || ($filtro[1] > 0 && $filtro[1] < $filas->count())
                // Que todo esté atrasado sí es una noticia.
                || ($clave === 'atrasadas' && $filtro[1] > 0))
            ->all();
    }

    private function entraEnElFiltro(RoadmapItem $tarea, string $filtro): bool
    {
        return match ($filtro) {
            'abiertas' => in_array($tarea->estado, Estado::abiertos(), true),
            'atrasadas' => $tarea->estaAtrasada(),
            'mias' => $tarea->responsable_id === Auth::id(),
            default => true,
        };
    }

    private static function sinAcentos(string $texto): string
    {
        return Str::lower(Str::ascii(trim($texto)));
    }

    public function crearTareaAction(): Action
    {
        return Action::make('crearTarea')
            ->label(fn () => $this->record->roadmapItems()->exists() ? 'Nueva tarea' : 'Crear la primera tarea')
            ->modalHeading('Nueva tarea')
            ->icon('heroicon-o-plus')
            ->authorize(fn () => Auth::user()->can('update', $this->record))
            ->schema(fn () => RoadmapItemForm::schema($this->record))
            ->modalSubmitActionLabel('Crear tarea')
            ->action(function (array $data): void {
                $this->record->roadmapItems()->create($data);
                // Con un filtro puesto, la tarea nueva podría no verse.
                $this->quitarFiltros();

                Notification::make()->title('Tarea creada')->success()->send();
            });
    }

    public function verTareaAction(): Action
    {
        return VerTareaAction::make('verTarea')
            // Solo las de este proyecto: el número llega del navegador.
            ->record(fn (array $arguments) => $this->record->roadmapItems()->findOrFail($arguments['tarea'] ?? null));
    }
}
