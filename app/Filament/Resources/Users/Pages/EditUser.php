<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected string $view = 'filament.pages.hoja-corta';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('verPerfil')
                ->label('Ver perfil')
                ->icon('heroicon-o-eye')
                ->color('gray')
                ->url(UserResource::getUrl('view', ['record' => $this->record])),

            DeleteAction::make()
                ->modalDescription(fn (User $record): string => $record->avisoAlEliminar()),
        ];
    }

    /** @return array<string, string> */
    protected function getViewData(): array
    {
        return [
            'guardar' => 'save',
            'boton' => 'Guardar cambios',
            'volver' => UserResource::getUrl('index'),
            'nota' => 'La biografía, los objetivos y las tecnologías los escribe cada uno en su perfil.',
        ];
    }
}
