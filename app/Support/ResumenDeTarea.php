<?php

namespace App\Support;

use App\Enums\Estado;
use App\Models\CambioEstado;
use App\Models\RoadmapItem;
use Illuminate\Support\Collection;

/**
 * Lo que se cuenta de una tarea al abrirla: cómo va, cuándo se entrega y qué ha pasado con ella.
 */
class ResumenDeTarea
{
    public function __construct(private RoadmapItem $tarea) {}

    /** «70 % hecho, con 6 días de retraso» o «Hecha en 13 días, 3 más de lo previsto». */
    public function titular(): string
    {
        $retraso = $this->tarea->estaAtrasada()
            ? ', '.trans_choice('{1} con 1 día de retraso|[2,*] con :count días de retraso', -$this->tarea->diasHastaEntrega())
            : '';

        return match ($this->tarea->estado) {
            Estado::Completado => $this->hecha(),
            Estado::Cancelado => 'Tarea cancelada',
            Estado::Pendiente => 'Sin empezar'.$retraso,
            default => $this->tarea->progreso.' % hecho'.$retraso,
        };
    }

    /** Cuándo se entrega o se terminó, y si estuvo parada: sin eso, los días no cuadran con las fechas. */
    public function fechas(): ?string
    {
        $parada = $this->tarea->diasParados();

        return implode(' ', array_filter([
            $this->entrega(),
            $parada
                ? ($this->tarea->estado === Estado::Completado ? 'Estuvo ' : 'Ha estado ')
                    .trans_choice('{1} 1 día parada.|[2,*] :count días parada.', $parada)
                : null,
        ])) ?: null;
    }

    private function entrega(): ?string
    {
        $entrega = $this->tarea->fecha_fin ? Fecha::larga($this->tarea->fecha_fin) : null;
        $dias = $this->tarea->diasHastaEntrega();

        if ($this->tarea->estado === Estado::Completado) {
            return implode(' ', array_filter([
                $this->tarea->fin_real ? 'Se terminó el '.Fecha::larga($this->tarea->fin_real).'.' : null,
                $entrega ? "Se entregaba el {$entrega}." : null,
            ])) ?: null;
        }

        return match (true) {
            $entrega === null => $this->tarea->estado === Estado::Cancelado ? null : 'Sin fecha de entrega.',
            $this->tarea->estado === Estado::Cancelado, $dias < 0 => "Se entregaba el {$entrega}.",
            $dias === 0 => 'Se entrega hoy.',
            $dias === 1 => 'Se entrega mañana.',
            default => "Se entrega el {$entrega}, dentro de {$dias} días.",
        };
    }

    /**
     * Los cambios de estado, del último al primero.
     *
     * @return Collection<int, array{cambio: CambioEstado, frase: string}>
     */
    public function actividad(): Collection
    {
        $cambios = $this->tarea->cambiosEstado()->with('usuario')->get();

        return $cambios
            ->map(fn (CambioEstado $cambio, int $i) => [
                'cambio' => $cambio,
                'frase' => $cambio->frase($i > 0 ? $cambios[$i - 1]->estado : null),
            ])
            ->reverse()
            ->values();
    }

    private function hecha(): string
    {
        $dias = $this->tarea->diasReales();

        if ($dias === null) {
            return 'Tarea completada';
        }

        $previstos = $this->tarea->diasPrevistos();
        $diferencia = $previstos === null ? null : $dias - $previstos;

        return trans_choice('{1} Hecha en 1 día|[2,*] Hecha en :count días', $dias).match (true) {
            $diferencia === null => '',
            $diferencia === 0 => ', lo previsto',
            default => ', '.abs($diferencia)."\u{A0}".($diferencia > 0 ? 'más' : 'menos').' de lo previsto',
        };
    }
}
