<?php

namespace App\Filament\Resources\Practicantes\Pages;

use App\Filament\Resources\Practicantes\PracticanteResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListPracticantes extends ListRecords
{
    protected static string $resource = PracticanteResource::class;

    protected function getHeaderActions(): array
    {
        if (! auth()->user()?->hasRole('admin')) {
            return [];
        }

        return [
            CreateAction::make(),
        ];
    }
}
