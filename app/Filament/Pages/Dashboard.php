<?php

namespace App\Filament\Pages;

use App\Filament\Actions\NuevaTareaAction;
use App\Filament\Widgets\CuentasPorAprobar;
use App\Filament\Widgets\EstadisticasGenerales;
use App\Filament\Widgets\MisEstadisticas;
use App\Filament\Widgets\MisTareas;
use App\Filament\Widgets\PrimerosPasos;
use App\Filament\Widgets\ProximasEntregas;
use App\Filament\Widgets\ProyectosPorCategoria;
use App\Filament\Widgets\TareasPendientes;
use App\Filament\Widgets\TareasPorEstado;
use App\Filament\Widgets\UltimosProyectos;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\AccountWidget;

class Dashboard extends BaseDashboard
{
    protected static string|\BackedEnum|null $navigationIcon =
        Heroicon::OutlinedChartBar;

    protected static string|\UnitEnum|null $navigationGroup =
        'General';

    protected function getHeaderActions(): array
    {
        return [
            NuevaTareaAction::make()->successRedirectUrl(static::getUrl()),
        ];
    }

    public function getWidgets(): array
    {
        return [
            AccountWidget::class,
            CuentasPorAprobar::class,
            PrimerosPasos::class,
            EstadisticasGenerales::class,
            ProximasEntregas::class,
            TareasPendientes::class,
            TareasPorEstado::class,
            ProyectosPorCategoria::class,
            UltimosProyectos::class,
            MisEstadisticas::class,
            MisTareas::class,
        ];
    }
}
