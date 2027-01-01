<?php

namespace App\Filament\Resources\Practicantes\Pages;

use App\Filament\Resources\Practicantes\PracticanteResource;
use App\Filament\Resources\Users\UserResource;
use App\Support\FilamentUrl;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\Auth;

class ViewPracticante extends ViewRecord
{
    protected static string $resource = PracticanteResource::class;

    protected string $view = 'filament.pages.perfil';

    /** El nombre ya encabeza el perfil. */
    public function getHeading(): string
    {
        return '';
    }

    public function mount(int|string $record): void
    {
        parent::mount($record);

        if (Auth::user()->hasRole('admin')) {
            $this->redirect(UserResource::getUrl('view', ['record' => $this->record]));
        }
    }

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
