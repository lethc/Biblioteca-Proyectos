<?php

namespace App\Support;

use App\Models\RoadmapItem;
use Carbon\CarbonInterface;

/**
 * Fechas para leer de un vistazo. El año solo sale si hace falta para no confundirse.
 */
class Fecha
{
    /** «3 ene», o «3 ene 2028» si queda lejos. */
    public static function corta(CarbonInterface $fecha): string
    {
        return str_replace('.', '', $fecha->isoFormat(self::cerca($fecha) ? 'D MMM' : 'D MMM YYYY'));
    }

    /** «3 de enero», o «3 de enero de 2028» si queda lejos. */
    public static function larga(CarbonInterface $fecha): string
    {
        return $fecha->isoFormat(self::cerca($fecha) ? 'D [de] MMMM' : 'D [de] MMMM [de] YYYY');
    }

    private static function cerca(CarbonInterface $fecha): bool
    {
        return abs($fecha->diffInDays(RoadmapItem::hoy())) <= 180;
    }
}
