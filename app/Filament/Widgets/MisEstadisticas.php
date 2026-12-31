<?php

namespace App\Filament\Widgets;

use App\Enums\Estado;
use App\Models\Proyecto;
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
        $atrasadas = $user->tareas()->atrasadas()->count();

        return [
            Stat::make('Mis proyectos', Proyecto::dondeParticipa($user)->count())
                ->description('Como responsable o miembro')
                ->color('primary')
                ->icon('heroicon-o-folder'),

            Stat::make('Tareas por hacer', $user->tareas()->abiertas()->count())
                ->description($atrasadas
                    ? trans_choice('{1} 1 atrasada|[2,*] :count atrasadas', $atrasadas)
                    : 'Ninguna atrasada')
                ->descriptionIcon($atrasadas ? 'heroicon-m-exclamation-triangle' : null)
                ->color($atrasadas ? 'danger' : 'gray')
                ->icon('heroicon-o-calendar-days'),

            Stat::make('Tareas terminadas', $user->tareas()->where('estado', Estado::Completado)->count())
                ->description('En todos tus proyectos')
                ->color('success')
                ->icon('heroicon-o-check-circle'),
        ];
    }
}
