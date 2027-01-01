<?php

namespace App\Filament\Widgets;

use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

/**
 * Un gráfico de barras del Escritorio. Cada barra lleva su cifra y abre la lista de lo que cuenta.
 */
abstract class Grafico extends Widget
{
    protected string $view = 'filament.widgets.grafico';

    /** Al aprobar, dar o completar algo en el Escritorio, las cifras cambian. */
    protected $listeners = ['tareas-cambiadas' => '$refresh'];

    /** De pie para lo que avanza en el tiempo; tumbadas para comparar nombres. */
    protected bool $dePie = false;

    public static function canView(): bool
    {
        return Auth::user()?->hasRole('admin') ?? false;
    }

    abstract protected function titulo(): string;

    /**
     * @return array<int, array{nombre: string, total: int, enlace: string, color?: string, icono?: string}>
     */
    abstract protected function barras(): array;

    protected function resumen(int $total): ?string
    {
        return null;
    }

    protected function getViewData(): array
    {
        $barras = $this->barras();
        $total = array_sum(array_column($barras, 'total'));

        return [
            'titulo' => $this->titulo(),
            'resumen' => $total ? $this->resumen($total) : null,
            'barras' => $barras,
            'mayor' => max([0, ...array_column($barras, 'total')]),
            'dePie' => $this->dePie,
        ];
    }
}
