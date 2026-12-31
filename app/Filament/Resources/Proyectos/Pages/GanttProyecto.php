<?php

namespace App\Filament\Resources\Proyectos\Pages;

use App\Filament\Resources\Proyectos\ProyectoResource;
use App\Models\RoadmapItem;
use Carbon\CarbonInterface;
use Filament\Actions\Action;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;

class GanttProyecto extends Page
{
    use InteractsWithRecord;

    protected static string $resource = ProyectoResource::class;

    protected static ?string $title = 'Gantt';

    protected string $view =
        'filament.resources.proyectos.pages.gantt-proyecto';

    /** Tareas con fechas, en el formato de Frappe Gantt. */
    public array $tareas = [];

    /** Títulos de las tareas que no se pueden colocar en el calendario. */
    public array $sinFechas = [];

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);

        [$conFechas, $sinFechas] = $this->record->roadmapItems()
            ->with('responsable')
            ->get()
            ->partition(fn (RoadmapItem $tarea) => $this->inicio($tarea) !== null);

        $this->sinFechas = $sinFechas->pluck('titulo')->values()->all();

        $this->tareas = $conFechas
            ->sortBy(fn (RoadmapItem $tarea) => $this->inicio($tarea))
            ->map(fn (RoadmapItem $tarea) => [
                'id' => (string) $tarea->id,
                'name' => $tarea->titulo,
                'start' => $this->inicio($tarea)->toDateString(),
                'end' => max($this->inicio($tarea), $this->fin($tarea))->toDateString(),
                'progress' => $tarea->progreso,
                'custom_class' => 'estado-'.$tarea->estado->value,
                'estado' => $tarea->estado->getLabel(),
                'responsable' => $tarea->responsable?->name ?? 'Sin asignar',
                'previsto' => $this->periodo($tarea->fecha_inicio, $tarea->fecha_fin),
                'real' => $this->periodo($tarea->inicio_real, $tarea->fin_real),
            ])
            ->values()
            ->all();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('volver')
                ->label('Proyecto')
                ->icon('heroicon-o-arrow-left')
                ->color('gray')
                ->url(ProyectoResource::getUrl('vista', ['record' => $this->record, 'tab' => 'roadmap'])),

            Action::make('roadmap')
                ->label('Hoja de ruta')
                ->icon('heroicon-o-list-bullet')
                ->url(ProyectoResource::getUrl('roadmap', ['record' => $this->record])),
        ];
    }

    /**
     * Se dibuja lo previsto; si no se planificó, lo que de verdad ocurrió.
     */
    private function inicio(RoadmapItem $tarea): ?CarbonInterface
    {
        return $tarea->fecha_inicio ?? $tarea->inicio_real ?? $tarea->fecha_fin ?? $tarea->fin_real;
    }

    private function fin(RoadmapItem $tarea): ?CarbonInterface
    {
        return $tarea->fecha_fin ?? $tarea->fin_real ?? $this->inicio($tarea);
    }

    private function periodo(?CarbonInterface $inicio, ?CarbonInterface $fin): string
    {
        return ($inicio?->format('d/m/Y') ?? '—').' al '.($fin?->format('d/m/Y') ?? '—');
    }
}
