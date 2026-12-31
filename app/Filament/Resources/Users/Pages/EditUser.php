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

    protected function getHeaderActions(): array
    {
        return [

            Action::make('volver')
                ->label('Volver')
                ->icon('heroicon-o-arrow-left')
                ->color('gray')
                ->url(route('filament.admin.resources.users.index')),

            Action::make('verPerfil')
                ->label('Ver perfil')
                ->icon('heroicon-o-eye')
                ->color('gray')
                ->url(
                    UserResource::getUrl(
                        'view',
                        ['record' => $this->record]
                    )
                ),

            DeleteAction::make()
                ->modalDescription(fn (User $record): string => $record->avisoAlEliminar()),

        ];
    }
}
