<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use Filament\Resources\Pages\CreateRecord;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    protected static ?string $title = 'Crear usuario';

    protected string $view = 'filament.resources.users.pages.cuenta';

    /** @return array<string, string> */
    protected function getViewData(): array
    {
        return [
            'guardar' => 'create',
            'volver' => UserResource::getUrl('index'),
            'nota' => 'Podrá entrar desde ese momento. Su perfil lo completa cada uno.',
        ];
    }
}
