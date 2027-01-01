<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Actions\AprobarCuentaAction;
use App\Filament\Actions\RechazarCuentaAction;
use App\Filament\Resources\Users\UserResource;
use App\Support\FilamentUrl;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewUser extends ViewRecord
{
    protected static string $resource = UserResource::class;

    protected string $view = 'filament.pages.perfil';

    /** El nombre ya encabeza el perfil. */
    public function getHeading(): string
    {
        return '';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('volver')
                ->label('Volver')
                ->icon('heroicon-o-arrow-left')
                ->color('gray')
                ->url(
                    FilamentUrl::volver(UserResource::getUrl('index'))
                ),
            AprobarCuentaAction::make()
                ->color('primary'),
            RechazarCuentaAction::make()
                ->successRedirectUrl(UserResource::getUrl('index')),
            EditAction::make(),
        ];
    }
}
