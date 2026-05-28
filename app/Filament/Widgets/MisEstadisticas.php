<?php

namespace App\Filament\Widgets;

use App\Models\Proyecto;
use App\Models\RoadmapItem;

use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

use Illuminate\Support\Facades\Auth;

class MisEstadisticas extends StatsOverviewWidget
{
    public static function canView(): bool
    {
        return ! Auth::user()?->hasRole('admin');
    }

    protected function getStats(): array
    {
        $user = Auth::user();

        $misProyectos = Proyecto::where(
            'user_id',
            $user->id
        )->count();

        $misTareas = RoadmapItem::whereHas(
            'proyecto',
            fn ($query) => $query->where(
                'user_id',
                $user->id
            )
        )->count();

        $misCompletados = RoadmapItem::where(
            'estado',
            'completado'
        )
            ->whereHas(
                'proyecto',
                fn ($query) => $query->where(
                    'user_id',
                    $user->id
                )
            )
            ->count();

        return [

            Stat::make(
                'Mis proyectos',
                $misProyectos
            )

                ->description('Proyectos asignados')

                ->color('primary')

                ->icon('heroicon-o-folder'),

            Stat::make(
                'Mis tareas',
                $misTareas
            )

                ->description('Roadmap total')

                ->color('warning')

                ->icon('heroicon-o-calendar-days'),

            Stat::make(
                'Completados',
                $misCompletados
            )

                ->description('Tareas finalizadas')

                ->color('success')

                ->icon('heroicon-o-check-circle'),

        ];
    }
}
