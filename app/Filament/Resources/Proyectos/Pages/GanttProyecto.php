<?php

namespace App\Filament\Resources\Proyectos\Pages;

use App\Filament\Resources\Proyectos\ProyectoResource;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;

class GanttProyecto extends Page
{
    use InteractsWithRecord;

    protected static string $resource = ProyectoResource::class;

    protected string $view =
        'filament.resources.proyectos.pages.gantt-proyecto';

    public array $tasks = [];

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);

        $this->tasks =
            $this->record
                ->roadmapItems
                ->map(function ($item) {

                    return [

                        'id' => $item->id,

                        'name' => $item->titulo,

                        'start' => $item->fecha_inicio
                                ? $item->fecha_inicio
                                : now()->toDateString(),

                        'end' => $item->fecha_fin
                                ? $item->fecha_fin
                                : now()->addDays(3)->toDateString(),

                        'progress' => $item->progreso,

                    ];
                })
                ->toArray();
    }
}
