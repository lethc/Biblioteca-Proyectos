<?php

namespace App\Support;

use App\Enums\Estado;
use App\Models\Proyecto;
use App\Models\RoadmapItem;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Las tareas de un proyecto, o una sola, en el calendario: lo previsto junto a lo que de verdad duró.
 * Las posiciones van en porcentaje del ancho, de la primera fecha a la última.
 */
class LineaDeTiempo
{
    /** @var Collection<int, RoadmapItem> */
    private Collection $tareas;

    private Carbon $hoy;

    private ?Carbon $inicio = null;

    private int $dias = 0;

    public function __construct(Proyecto $proyecto, ?RoadmapItem $sola = null)
    {
        $this->hoy = Carbon::parse(RoadmapItem::hoy());

        $this->tareas = $proyecto->roadmapItems()
            ->when($sola, fn ($query) => $query->whereKey($sola->id))
            ->with(['responsable', 'cambiosEstado'])
            ->get()
            ->sortBy(fn (RoadmapItem $tarea) => [
                ($tarea->fecha_inicio ?? $tarea->inicio_real ?? $tarea->fecha_fin)?->toDateString() ?? '9999',
                $tarea->id,
            ])
            ->values();

        $fechas = $this->tareas->flatMap(fn (RoadmapItem $tarea) => [
            $tarea->fecha_inicio, $tarea->fecha_fin, $tarea->inicio_real, $this->finReal($tarea),
        ])->filter()->map->toDateString();

        if ($fechas->isEmpty()) {
            return;
        }

        $entrega = $sola ? '' : $proyecto->fecha_fin?->toDateString() ?? '';

        $this->inicio = Carbon::parse($fechas->min());
        $this->dias = (int) $this->inicio->diffInDays(max($fechas->max(), $entrega)) + 1;
    }

    public function tieneFechas(): bool
    {
        return $this->inicio !== null;
    }

    /**
     * @return Collection<int, array{tarea: RoadmapItem, previsto: ?array{float, float}, real: ?array{float, float}, tardo: bool, previstoTexto: ?string, realTexto: ?string, detalle: string}>
     */
    public function filas(): Collection
    {
        return $this->tareas->map(function (RoadmapItem $tarea) {
            $finReal = $this->finReal($tarea);
            $diasReales = $tarea->diasReales();
            $desde = $tarea->fecha_inicio ?? $tarea->fecha_fin;
            $hasta = $tarea->fecha_fin ?? $tarea->fecha_inicio;

            $previstoTexto = $desde ? $this->intervalo($desde, $hasta) : null;
            $realTexto = $tarea->inicio_real && $finReal ? match ($tarea->estado) {
                Estado::Completado => $this->intervalo($tarea->inicio_real, $finReal),
                Estado::Pausado => $this->intervalo($tarea->inicio_real, $finReal).', en pausa',
                default => 'desde el '.Fecha::corta($tarea->inicio_real),
            } : null;

            return [
                'tarea' => $tarea,
                'previsto' => $desde ? $this->barra($desde, $hasta) : null,
                'real' => $tarea->inicio_real && $finReal ? $this->barra($tarea->inicio_real, $finReal) : null,
                'tardo' => $diasReales !== null && $tarea->diasPrevistos() !== null && $diasReales > $tarea->diasPrevistos(),
                'previstoTexto' => $previstoTexto,
                'realTexto' => $realTexto,
                'detalle' => implode(' ', array_filter([
                    $previstoTexto ? "Previsto: {$previstoTexto}." : null,
                    $realTexto ? "Real: {$realTexto}." : null,
                ])),
            ];
        });
    }

    /**
     * Dónde cae hoy, o nada si queda fuera del dibujo.
     */
    public function hoy(): ?float
    {
        if (! $this->tieneFechas()) {
            return null;
        }

        $dia = $this->dia($this->hoy);

        // A media jornada: ni al principio ni al final del día.
        return $dia >= 0 && $dia < $this->dias ? $this->porcentaje($dia + .5) : null;
    }

    /**
     * Las fechas del borde de arriba: ocho como mucho, a semanas enteras.
     *
     * @return array<int, array{posicion: float, texto: string}>
     */
    public function marcas(): array
    {
        $paso = max(1, (int) ceil($this->dias / 7 / 8)) * 7;
        $marcas = [];
        $mes = null;

        // La última necesita sitio para su texto.
        for ($dia = 0; $dia === 0 || $dia < $this->dias * .96; $dia += $paso) {
            $fecha = $this->inicio->copy()->addDays($dia);
            $formato = match (true) {
                $this->dias > 330 => 'MMM YYYY',
                $fecha->month !== $mes => 'D MMM',
                default => 'D',
            };
            $marcas[] = [
                'posicion' => $this->porcentaje($dia),
                'texto' => str_replace('.', '', $fecha->isoFormat($formato)),
            ];
            $mes = $fecha->month;
        }

        return $marcas;
    }

    /**
     * Hasta cuándo llega la barra real: hoy, si se sigue trabajando en la tarea, o el día en que se pausó.
     */
    private function finReal(RoadmapItem $tarea): ?CarbonInterface
    {
        return match (true) {
            ! $tarea->inicio_real => null,
            $tarea->estado === Estado::Completado => $tarea->fin_real,
            $tarea->estado === Estado::Cancelado => null,
            $tarea->estado === Estado::Pausado => ($tarea->cambiosEstado->last()?->fecha ?? $this->hoy)->copy()->max($tarea->inicio_real),
            default => $this->hoy->copy()->max($tarea->inicio_real),
        };
    }

    /**
     * @return array{float, float} dónde empieza y cuánto ocupa
     */
    private function barra(CarbonInterface $desde, CarbonInterface $hasta): array
    {
        $inicio = $this->dia($desde);

        return [
            $this->porcentaje($inicio),
            $this->porcentaje(max(1, $this->dia($hasta) - $inicio + 1)),
        ];
    }

    private function intervalo(CarbonInterface $desde, CarbonInterface $hasta): string
    {
        return $desde->isSameDay($hasta)
            ? 'el '.Fecha::corta($desde)
            : 'del '.Fecha::corta($desde).' al '.Fecha::corta($hasta);
    }

    private function dia(CarbonInterface $fecha): int
    {
        return (int) round($this->inicio->diffInDays($fecha->toDateString(), false));
    }

    private function porcentaje(float $dias): float
    {
        return round($dias / $this->dias * 100, 2);
    }
}
