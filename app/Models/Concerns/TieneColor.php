<?php

namespace App\Models\Concerns;

/**
 * Lo que se reconoce por su color en las listas.
 */
trait TieneColor
{
    /** El de la lista que más se distingue de los que ya están usados. */
    public static function colorLibre(): string
    {
        $usados = self::pluck('color')->map(self::componentes(...));

        return collect(['#0ea5e9', '#a855f7', '#f59e0b', '#22c55e', '#ef4444', '#ec4899', '#6366f1', '#84cc16'])
            ->sortByDesc(fn (string $color) => $usados->min(fn (array $usado) => array_sum(array_map(
                fn (int $a, int $b) => ($a - $b) ** 2,
                self::componentes($color),
                $usado,
            ))))
            ->first();
    }

    /** @return array<int, int> */
    private static function componentes(string $color): array
    {
        return array_map(intval(...), sscanf($color, '#%2x%2x%2x'));
    }
}
