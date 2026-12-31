<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\Seguimiento;
use App\Filament\Resources\Grupos\GrupoResource;
use App\Filament\Resources\Proyectos\ProyectoResource;
use App\Filament\Resources\Users\UserResource;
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
            Stat::make('Practicantes', User::practicantes()->count())
                ->description('Con acceso')
                ->color('success')
                ->icon('heroicon-o-users')
                ->url(UserResource::getUrl('index')),

            Stat::make('Proyectos', Proyecto::count())
                ->description('En la biblioteca')
                ->color('warning')
                ->icon('heroicon-o-folder')
                ->url(ProyectoResource::getUrl('index')),

            Stat::make('Tareas por hacer', RoadmapItem::abiertas()->count())
                ->description('En todos los proyectos')
                ->color('info')
                ->icon('heroicon-o-calendar-days')
                ->url(Seguimiento::getUrl()),

            Stat::make('Grupos', Grupo::count())
                ->description('Equipos de trabajo')
                ->color('primary')
                ->icon('heroicon-o-user-group')
                ->url(GrupoResource::getUrl('index')),
        ];
    }

    public static function canView(): bool
    {
        return Auth::user()?->hasRole('admin') ?? false;
    }
}
