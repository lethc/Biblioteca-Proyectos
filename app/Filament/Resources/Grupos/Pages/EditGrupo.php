<?php

namespace App\Filament\Resources\Grupos\Pages;

use App\Filament\Resources\Grupos\GrupoResource;
use App\Models\Grupo;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditGrupo extends EditRecord
{
    protected static string $resource = GrupoResource::class;

    protected string $view = 'filament.pages.hoja-corta';

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->modalDescription(fn (Grupo $record): string => $record->avisoAlEliminar()),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return GrupoResource::getUrl('index');
    }

    /** @return array<string, string> */
    protected function getViewData(): array
    {
        return [
            'guardar' => 'save',
            'boton' => 'Guardar cambios',
            'volver' => GrupoResource::getUrl('index'),
            'nota' => 'Los miembros de un grupo se ven entre ellos en Compañeros.',
        ];
    }
}
