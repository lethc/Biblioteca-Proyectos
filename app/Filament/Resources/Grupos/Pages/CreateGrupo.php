<?php

namespace App\Filament\Resources\Grupos\Pages;

use App\Filament\Resources\Grupos\GrupoResource;
use Filament\Resources\Pages\CreateRecord;

class CreateGrupo extends CreateRecord
{
    protected static string $resource = GrupoResource::class;

    protected static ?string $title = 'Crear grupo';

    protected string $view = 'filament.pages.hoja-corta';

    protected function getRedirectUrl(): string
    {
        return GrupoResource::getUrl('index');
    }

    /** @return array<string, string> */
    protected function getViewData(): array
    {
        return [
            'guardar' => 'create',
            'boton' => 'Crear grupo',
            'volver' => GrupoResource::getUrl('index'),
            'nota' => 'Los miembros de un grupo se ven entre ellos en Compañeros.',
        ];
    }
}
