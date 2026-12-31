<?php

namespace App\Filament\Widgets;

use App\Enums\Estado;
use App\Enums\Plazo;
use App\Filament\Pages\Seguimiento;
use App\Models\RoadmapItem;

/**
 * Cuántas tareas abiertas se entregan cada semana.
 */
class ProximasEntregas extends Grafico
{
    protected int|string|array $columnSpan = 'full';

    protected bool $dePie = true;

    protected function titulo(): string
    {
        return 'Próximas entregas';
    }

    protected function resumen(int $total): string
    {
        return trans_choice('{1} 1 tarea por hacer|[2,*] :count tareas por hacer', $total);
    }

    protected function barras(): array
    {
        return array_map(fn (Plazo $plazo) => [
            'nombre' => $plazo->getLabel(),
            'total' => RoadmapItem::abiertas()->conPlazo($plazo)->count(),
            'enlace' => Seguimiento::getUrl(['filters' => [
                'estado' => ['values' => array_column(Estado::abiertos(), 'value')],
                'entrega' => ['value' => $plazo->value],
            ]]),
            ...match ($plazo) {
                Plazo::Atrasada => ['color' => 'danger', 'icono' => 'heroicon-m-exclamation-triangle'],
                Plazo::SinFecha => ['color' => 'gray'],
                default => [],
            },
        ], Plazo::cases());
    }
}
