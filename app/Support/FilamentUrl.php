<?php

namespace App\Support;

use Filament\Facades\Filament;
use Illuminate\Support\Str;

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

    /**
     * La página del panel desde la que se llegó, o la lista si se llegó desde fuera
     * o desde otra página de la misma sección: así «Volver» siempre sale de ella.
     *
     * Hay que llamarla al abrir la página. En los cambios posteriores, el navegador
     * da como página anterior la propia página.
     */
    public static function anterior(string $lista): string
    {
        $anterior = url()->previous($lista);
        $panel = url(Filament::getCurrentOrDefaultPanel()->getPath());

        $sirve = Str::is([$panel, "{$panel}/*", "{$panel}?*"], $anterior)
            && ! Str::is(["{$lista}/*", "{$panel}/login*", "{$panel}/register*"], $anterior);

        return $sirve ? $anterior : $lista;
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
