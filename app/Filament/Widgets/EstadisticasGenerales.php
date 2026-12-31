<?php

namespace App\Filament\Widgets;

use App\Models\Grupo;
use App\Models\Proyecto;
use App\Models\RoadmapItem;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;

class EstadisticasGenerales extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        return [

            Stat::make(

                'Practicantes',

                User::role('practicante')->count()

            )

                ->description('Usuarios registrados')

                ->color('success')

                ->icon('heroicon-o-users'),

            Stat::make(

                'Proyectos',

                Proyecto::count()

            )

                ->description('Proyectos totales')

                ->color('warning')

                ->icon('heroicon-o-folder'),

            Stat::make(

                'Tareas',

                RoadmapItem::count()

            )

                ->description('Tareas registradas')

                ->color('info')

                ->icon('heroicon-o-calendar-days'),

            Stat::make(

                'Grupos',

                Grupo::count()

            )

                ->description('Equipos de trabajo')

                ->color('primary')

                ->icon('heroicon-o-user-group'),

        ];
    }

    public static function canView(): bool
    {
        return Auth::user()?->hasRole('admin') ?? false;
    }
}
