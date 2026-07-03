<?php

namespace App\Filament\Resources\Practicantes\Pages;

use App\Filament\Resources\Practicantes\PracticanteResource;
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
                    request()->query('from')
                        ? urldecode(request()->query('from'))
                        : PracticanteResource::getUrl('index')
                ),

            // Action::make('editar')
            //     ->label('Editar')
            //     ->icon('heroicon-o-pencil-square')
            //     ->color('primary')
            //     ->url(
            //         route(
            //             'filament.admin.resources.users.edit',
            //             $this->record
            //         )
            //     ),

        ];
    }
}
