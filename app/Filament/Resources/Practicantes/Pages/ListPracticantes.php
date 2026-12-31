<?php

namespace App\Filament\Resources\Practicantes\Pages;

use App\Filament\Resources\Practicantes\PracticanteResource;
use App\Filament\Resources\Users\UserResource;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Auth;

class ListPracticantes extends ListRecords
{
    protected static string $resource = PracticanteResource::class;

    public function mount(): void
    {
        parent::mount();

        // Los enlaces guardados de cuando el administrador también entraba por aquí.
        if (Auth::user()->hasRole('admin')) {
            $this->redirect(UserResource::getUrl('index'));
        }
    }
}
