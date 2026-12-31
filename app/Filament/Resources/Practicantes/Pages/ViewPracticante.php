<?php

namespace App\Filament\Resources\Practicantes\Pages;

use App\Filament\Resources\Practicantes\PracticanteResource;
use App\Support\FilamentUrl;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;

class ViewPracticante extends ViewRecord
{
    protected static string $resource = PracticanteResource::class;

    protected string $view =
        'filament.resources.practicantes.pages.view-practicante';

    protected function getHeaderActions(): array
    {
        return [

            Action::make('volver')
                ->label('Volver')
                ->icon('heroicon-o-arrow-left')
                ->color('gray')
                ->url(
                    FilamentUrl::volver(PracticanteResource::getUrl('index'))
                ),

        ];
    }
}
