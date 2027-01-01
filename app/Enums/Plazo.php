<?php

namespace App\Enums;

use App\Models\RoadmapItem;
use Carbon\CarbonInterface;
use Filament\Support\Contracts\HasLabel;
use Illuminate\Support\Carbon;

/**
 * Cuándo hay que entregar una tarea, por semanas de lunes a domingo.
 */
enum Plazo: string implements HasLabel
{
    case Atrasada = 'atrasada';
    case EstaSemana = 'esta';
    case Semana1 = 'semana-1';
    case Semana2 = 'semana-2';
    case Semana3 = 'semana-3';
    case MasAdelante = 'adelante';
    case SinFecha = 'sin-fecha';

    public function getLabel(): string
    {
        return match ($this) {
            self::Atrasada => 'Atrasadas',
            self::EstaSemana => 'Esta semana',
            self::MasAdelante => 'Más adelante',
            self::SinFecha => 'Sin fecha',
            default => self::semana(...$this->limites()),
        };
    }

    /**
     * El primer y el último día del plazo, los dos incluidos.
     *
     * @return array{?CarbonInterface, ?CarbonInterface}
     */
    public function limites(): array
    {
        $hoy = Carbon::parse(RoadmapItem::hoy());
        $lunes = $hoy->copy()->startOfWeek(CarbonInterface::MONDAY);
        $semana = fn (int $n) => [$lunes->copy()->addWeeks($n), $lunes->copy()->addWeeks($n)->addDays(6)];

        return match ($this) {
            self::Atrasada => [null, $hoy->copy()->subDay()],
            self::EstaSemana => [$hoy, $semana(0)[1]],
            self::Semana1 => $semana(1),
            self::Semana2 => $semana(2),
            self::Semana3 => $semana(3),
            self::MasAdelante => [$semana(4)[0], null],
            self::SinFecha => [null, null],
        };
    }

    /**
     * Lo mismo que RoadmapItem::scopeConPlazo(), para una fecha que ya se tiene.
     */
    public function incluye(?CarbonInterface $fecha): bool
    {
        if ($fecha === null || $this === self::SinFecha) {
            return $fecha === null && $this === self::SinFecha;
        }

        [$desde, $hasta] = $this->limites();
        $dia = $fecha->toDateString();

        return (! $desde || $dia >= $desde->toDateString()) && (! $hasta || $dia <= $hasta->toDateString());
    }

    private static function semana(CarbonInterface $desde, CarbonInterface $hasta): string
    {
        $mes = fn (CarbonInterface $dia) => rtrim($dia->isoFormat('MMM'), '.');

        return $desde->isSameMonth($hasta)
            ? "{$desde->day}–{$hasta->day} {$mes($hasta)}"
            : "{$desde->day} {$mes($desde)} – {$hasta->day} {$mes($hasta)}";
    }
}
