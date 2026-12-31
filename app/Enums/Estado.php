<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

/**
 * En qué punto está un proyecto o una tarea.
 */
enum Estado: string implements HasColor, HasIcon, HasLabel
{
    case Pendiente = 'pendiente';
    case EnProgreso = 'en_progreso';
    case Pausado = 'pausado';
    case Completado = 'completado';
    case Cancelado = 'cancelado';

    /**
     * Los estados que todavía piden trabajo o una decisión.
     *
     * @return array<int, self>
     */
    public static function abiertos(): array
    {
        return [self::Pendiente, self::EnProgreso, self::Pausado];
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::Pendiente => 'Pendiente',
            self::EnProgreso => 'En progreso',
            self::Pausado => 'Pausado',
            self::Completado => 'Completado',
            self::Cancelado => 'Cancelado',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pendiente => 'gray',
            self::EnProgreso => 'warning',
            self::Pausado => 'info',
            self::Completado => 'success',
            self::Cancelado => 'danger',
        };
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::Pendiente => 'heroicon-m-clock',
            self::EnProgreso => 'heroicon-m-play',
            self::Pausado => 'heroicon-m-pause',
            self::Completado => 'heroicon-m-check-circle',
            self::Cancelado => 'heroicon-m-x-circle',
        };
    }
}
