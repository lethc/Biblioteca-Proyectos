<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Proyectos\ProyectoResource;
use App\Models\Categoria;
use App\Models\Proyecto;

class ProyectosPorCategoria extends Grafico
{
    protected function titulo(): string
    {
        return 'Proyectos por categoría';
    }

    protected function resumen(int $total): string
    {
        return trans_choice('{1} 1 proyecto en total|[2,*] :count proyectos en total', $total);
    }

    protected function barras(): array
    {
        $barra = fn (string $nombre, int $total, int|string $clave) => [
            'nombre' => $nombre,
            'total' => $total,
            'enlace' => ProyectoResource::getUrl('index', ['filters' => ['categoria' => ['values' => [$clave]]]]),
        ];

        $barras = Categoria::query()
            ->has('proyectos')
            ->withCount('proyectos')
            ->orderByDesc('proyectos_count')
            ->orderBy('nombre')
            ->get()
            ->map(fn (Categoria $categoria) => $barra($categoria->nombre, $categoria->proyectos_count, $categoria->id))
            ->all();

        if ($sueltos = Proyecto::whereNull('categoria_id')->count()) {
            $barras[] = ['color' => 'gray', ...$barra('Sin categoría', $sueltos, '__empty')];
        }

        return $barras;
    }
}
