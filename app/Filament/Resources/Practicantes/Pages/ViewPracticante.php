<?php

namespace App\Filament\Resources\Practicantes\Pages;

use App\Filament\Resources\Practicantes\PracticanteResource;
use Filament\Resources\Pages\ViewRecord;
use Filament\Forms\Components\RichEditor;

class ViewPracticante extends ViewRecord
{
    protected static string $resource = PracticanteResource::class;

    protected string $view =
        'filament.resources.practicantes.pages.view-practicante';

    protected function getHeaderActions(): array
    {
        return [];
    }
}
