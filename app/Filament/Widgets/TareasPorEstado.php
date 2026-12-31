<?php

namespace App\Filament\Widgets;

use App\Enums\Estado;
use App\Filament\Pages\Seguimiento;
use App\Models\RoadmapItem;

class TareasPorEstado extends Grafico
{
    protected function titulo(): string
    {
        return 'Tareas por estado';
    }

    protected function resumen(int $total): string
    {
        return trans_choice('{1} 1 tarea en total|[2,*] :count tareas en total', $total);
    }

    protected function barras(): array
    {
        $totales = RoadmapItem::query()->toBase()
            ->selectRaw('estado, count(*) as total')
            ->groupBy('estado')
            ->pluck('total', 'estado');

        return array_map(fn (Estado $estado) => [
            'nombre' => $estado->getLabel(),
            'total' => (int) $totales->get($estado->value, 0),
            'enlace' => Seguimiento::getUrl(['filters' => ['estado' => ['values' => [$estado->value]]]]),
            'color' => $estado->getColor(),
            'icono' => $estado->getIcon(),
        ], Estado::cases());
    }
}
