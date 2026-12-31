<?php

namespace App\Support;

class FilamentUrl
{
    /**
     * Dirección de regreso. Solo se acepta si es de este mismo sitio:
     * «from» viaja en el enlace y cualquiera puede escribirlo.
     */
    public static function volver(string $porDefecto): string
    {
        $from = (string) request()->query('from');

        return str_starts_with($from, request()->getSchemeAndHttpHost().'/') ? $from : $porDefecto;
    }

    public static function withReturn(string $route, array $parameters = []): string
    {
        return route($route, array_merge(
            $parameters,
            [
                'from' => request()->fullUrl(),
            ]
        ));
    }
}
